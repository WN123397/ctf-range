#!/usr/bin/env python3
"""把仓库里的题目材料同步进本地 CTFd（幂等，可反复运行）。

同步四样东西：
  1. 题目（名字/分类/题面/分值/state）
  2. flag（来自 .env，每次启动随机生成的那份）
  3. 提示（来自仓库根的 hints.json，分级 + 花钱解锁）
  4. 附件（challenges/<id>/files/ 里的所有文件）
另外还会写一页「比赛说明」到首页（Pages 里 route=index 的那页）。

用法：
    ./scripts/start-ctfd.sh                 # 起 CTFd
    # 浏览器打开 http://localhost:8200 完成 Setup，然后 Admin -> Settings -> Access Tokens 生成 token
    echo '<你的 token>' > .ctfd-token
    python3 scripts/sync-ctfd.py            # 导入全部
    python3 scripts/sync-ctfd.py --only c1-waf-inline   # 只同步一道（调度台部署后自动这么调）
    python3 scripts/sync-ctfd.py --dry-run  # 只打印，不发请求
"""

import argparse
import json
import os
import secrets
import sys
import urllib.error
import urllib.request

REPO = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))

DRY = False


class ApiError(Exception):
    """单次请求失败。主流程按题捕获，一道题失败不影响其他题。"""


# ---------------------------------------------------------------- HTTP

def api(url, token, method="GET", payload=None, soft=False):
    """soft=True 时不抛异常，而是返回 {'success': False, 'error': ...}。"""
    data = json.dumps(payload).encode("utf-8") if payload is not None else None
    if DRY:
        print("    [dry] %s %s %s" % (method, url, json.dumps(payload, ensure_ascii=False)[:160] if payload else ""))
        return {"success": True, "data": {}}
    req = urllib.request.Request(url, data=data, method=method)
    req.add_header("Authorization", "Token " + token)
    req.add_header("Content-Type", "application/json")
    req.add_header("Accept", "application/json")
    try:
        with urllib.request.urlopen(req, timeout=30) as resp:
            body = resp.read().decode("utf-8")
            return json.loads(body) if body.strip() else {}
    except urllib.error.HTTPError as exc:
        detail = exc.read().decode("utf-8", errors="replace")
        if soft:
            return {"success": False, "error": "HTTP %s: %s" % (exc.code, detail[:300])}
        raise ApiError("[%s %s] HTTP %s: %s" % (method, url, exc.code, detail[:400]))
    except urllib.error.URLError as exc:
        if soft:
            return {"success": False, "error": "连不上：%s" % exc.reason}
        raise ApiError("连不上 CTFd（%s）：%s" % (url, exc.reason))


def upload_file(url, token, challenge_id, path):
    """multipart 上传附件到某道题。CTFd 的表单字段名是 file（不是 files）。"""
    name = os.path.basename(path)
    with open(path, "rb") as fh:
        blob = fh.read()
    if DRY:
        print("    [dry] POST %s  file=%s (%d bytes)" % (url, name, len(blob)))
        return {"success": True, "data": [{"location": "0" * 32 + "_" + name}]}

    boundary = "----ctfrange" + secrets.token_hex(8)
    parts = []
    for field, value in (("challenge_id", str(challenge_id)), ("type", "challenge")):
        parts.append(("--%s\r\nContent-Disposition: form-data; name=\"%s\"\r\n\r\n%s\r\n"
                      % (boundary, field, value)).encode("utf-8"))
    parts.append(("--%s\r\nContent-Disposition: form-data; name=\"file\"; filename=\"%s\"\r\n"
                  "Content-Type: application/octet-stream\r\n\r\n" % (boundary, name)).encode("utf-8"))
    parts.append(blob)
    parts.append(("\r\n--%s--\r\n" % boundary).encode("utf-8"))
    body = b"".join(parts)

    req = urllib.request.Request(url, data=body, method="POST")
    req.add_header("Authorization", "Token " + token)
    req.add_header("Content-Type", "multipart/form-data; boundary=" + boundary)
    req.add_header("Accept", "application/json")
    try:
        with urllib.request.urlopen(req, timeout=120) as resp:
            return json.loads(resp.read().decode("utf-8"))
    except urllib.error.HTTPError as exc:
        detail = exc.read().decode("utf-8", errors="replace")
        return {"success": False, "error": "HTTP %s: %s" % (exc.code, detail[:300])}


def data_of(res):
    data = res.get("data") if isinstance(res, dict) else None
    if isinstance(data, dict):
        data = data.get("data")
    return data or []


# ---------------------------------------------------------------- 本地材料

def parse_challenge_yml(path):
    """只解析我们自己生成的那几个字段，不依赖 PyYAML。"""
    out = {"name": "", "category": "综合", "description": "", "value": 100, "difficulty": ""}
    if not os.path.isfile(path):
        return out
    lines = open(path, encoding="utf-8").read().splitlines()
    in_tags = False
    i = 0
    while i < len(lines):
        line = lines[i]
        stripped = line.strip()
        if line.startswith("name:"):
            out["name"] = stripped.split(":", 1)[1].strip().strip('"')
        elif line.startswith("category:"):
            out["category"] = stripped.split(":", 1)[1].strip() or "综合"
        elif line.startswith("value:"):
            try:
                out["value"] = int(stripped.split(":", 1)[1].strip())
            except ValueError:
                pass
        elif line.startswith("description:"):
            rest = stripped.split(":", 1)[1].strip()
            if rest and rest != "|":
                out["description"] = rest
            else:
                buf = []
                j = i + 1
                while j < len(lines) and (lines[j].startswith("  ") or lines[j].strip() == ""):
                    buf.append(lines[j][2:] if lines[j].startswith("  ") else "")
                    j += 1
                out["description"] = "\n".join(buf).strip()
                i = j - 1
        elif stripped == "tags:":
            in_tags = True
        elif in_tags and stripped.startswith("- ") and not out["difficulty"]:
            out["difficulty"] = stripped[2:].strip()
            in_tags = False
        i += 1
    return out


def load_env():
    envs = {}
    path = os.path.join(REPO, ".env")
    if os.path.isfile(path):
        for line in open(path, encoding="utf-8"):
            line = line.strip()
            if not line or line.startswith("#") or "=" not in line:
                continue
            key, val = line.split("=", 1)
            envs[key] = val
    return envs


def load_manifest():
    rows = []
    path = os.path.join(REPO, "manifest.tsv")
    with open(path, encoding="utf-8") as fh:
        for line in fh:
            parts = line.rstrip("\n").split("\t")
            if len(parts) < 4 or parts[0] == "id":
                continue
            rows.append(parts[:4])
    return rows


def load_hints():
    path = os.path.join(REPO, "hints.json")
    if not os.path.isfile(path):
        return {}
    with open(path, encoding="utf-8") as fh:
        return json.load(fh)


# ---------------------------------------------------------------- 同步各部件

def challenge_index(url, token):
    return {c.get("name"): c.get("id") for c in data_of(api(url + "/api/v1/challenges?view=admin", token))
            if isinstance(c, dict)}


def sync_flag(url, token, cid, content):
    """flag 的更新接口也是 PATCH（CTFd 没有 PUT）。"""
    flags = data_of(api(url + "/api/v1/flags?challenge_id=%d" % cid, token))
    if flags:
        api(url + "/api/v1/flags/%d" % flags[0].get("id"), token, "PATCH",
            {"challenge_id": cid, "type": "static", "content": content})
        return "已更新"
    api(url + "/api/v1/flags", token, "POST",
        {"challenge_id": cid, "type": "static", "content": content})
    return "已新建"


def sync_hints(url, token, cid, hints):
    """hints 是有序列表，下标越大越具体；后一条要等下一条解锁（分级）。

    幂等策略：CTFd 的列表接口拿不到未解锁 hint 的正文，所以按「顺序 + 条数」对齐，
    第 i 条对应的就是已有列表里第 i 条，多的新建。
    """
    if not hints:
        return None

    existing = sorted(data_of(api(url + "/api/v1/hints?challenge_id=%d" % cid, token)),
                      key=lambda h: h.get("id") or 0)
    ids, created, updated = [], 0, 0
    for i, hint in enumerate(hints):
        payload = {
            "challenge_id": cid,
            "content": hint["content"],
            "cost": int(hint.get("cost", 0)),
        }
        if i < len(existing):
            hid = existing[i].get("id")
            api(url + "/api/v1/hints/%d" % hid, token, "PATCH", payload)
            updated += 1
        else:
            res = api(url + "/api/v1/hints", token, "POST", payload, soft=True)
            hid = (res.get("data") or {}).get("id")
            created += 1
        ids.append(hid)

    # 第二遍设前置：第 i 条要求先解锁第 i-1 条
    chained = 0
    for i in range(1, len(ids)):
        if not ids[i] or not ids[i - 1]:
            continue
        res = api(url + "/api/v1/hints/%d" % ids[i], token, "PATCH",
                  {"requirements": {"prerequisites": [ids[i - 1]], "anon": False}}, soft=True)
        if res.get("success"):
            chained += 1
    return "新增 %d 更新 %d 分级 %d" % (created, updated, chained)


def orig_name(location):
    """CTFd 落盘时会给文件名加 32 位随机前缀，比对时剥掉。"""
    base = os.path.basename(location or "")
    if len(base) > 33 and base[32] == "_" and all(c in "0123456789abcdef" for c in base[:32]):
        return base[33:]
    return base


def sync_files(url, token, cid, folder):
    if not os.path.isdir(folder):
        return None
    names = sorted(n for n in os.listdir(folder) if os.path.isfile(os.path.join(folder, n)))
    if not names:
        return None

    res = api(url + "/api/v1/challenges/%d" % cid, token, soft=True)
    have = {orig_name(f.get("location")) for f in ((res.get("data") or {}).get("files") or [])}

    up, skip, fail = 0, 0, 0
    for name in names:
        if name in have:
            skip += 1
            continue
        r = upload_file(url + "/api/v1/files", token, cid, os.path.join(folder, name))
        if r.get("success"):
            up += 1
        else:
            fail += 1
            print("      ! 附件 %s 上传失败：%s" % (name, r.get("error", "")[:160]))
    return "传 %d 跳过 %d%s" % (up, skip, (" 失败 %d" % fail) if fail else "")


RULES_HTML = """\
<h1>靶场使用说明</h1>

<p>这是一套自己搭的 Web 靶场，环境和真实比赛同构：<b>平台只负责题面与提交，题目环境在独立容器里</b>。</p>

<h2>怎么做题</h2>
<ol>
  <li>进入任意一道题，题面底部有 <b>「▶ 点此启动靶机」</b>。</li>
  <li>点它会分配一台干净容器：随机生成 flag、起服务，大约 10–60 秒（第一次要拉镜像会慢一些）。</li>
  <li>启动完回到 <a href="__SCHED__/" target="_blank">调度台</a> 点「打开靶机」，或者直接用题面里给的地址。</li>
  <li>拿到 flag 后回到这里提交。flag 形如 <code>flag{24位十六进制}</code>。</li>
</ol>

<h2>规则</h2>
<ul>
  <li><b>flag 每道题每次启动都不一样</b>，别人博客里的 flag 一定提交不过——这点和真实比赛一致。</li>
  <li>容器默认存活 <b>60 分钟</b>，到点自动回收；不够用就在调度台重新点一次启动（会换新 flag，记得以新值为准）。</li>
  <li>停止 / 重启容器会清空题目里的运行期文件（比如你上传的木马），需要重新打一次。</li>
  <li>提示（Hint）按「方向 → 具体考点 → 接近答案」三级，越靠后花钱越多，而且要先解锁前一级。</li>
  <li>只打靶机，别攻击平台本身（CTFd、调度台、宿主）。</li>
</ul>

<h2>遇到问题</h2>
<ul>
  <li>题目打不开：先去调度台看状态。显示「运行中」但打不开，点一次「停止」再「启动」。</li>
  <li>页面 502 / 空白：容器可能还在构建，等 10 秒刷新。</li>
  <li>想要更真实的体验：当成限时赛来打，别一上来就翻 hint。</li>
</ul>
"""


def sync_pages(url, token, sched):
    pages = data_of(api(url + "/api/v1/pages", token))
    payload = {"title": "靶场使用说明", "content": RULES_HTML.replace("__SCHED__", sched)}
    page = next((p for p in pages if p.get("route") in ("index", "")), None)
    if page:
        api(url + "/api/v1/pages/%d" % page.get("id"), token, "PATCH", payload)
        return "更新首页"
    payload.update({"route": "index", "draft": False})
    api(url + "/api/v1/pages", token, "POST", payload)
    return "新建首页"


# ---------------------------------------------------------------- 主流程

def main():
    global DRY
    parser = argparse.ArgumentParser(description="把题目同步进本地 CTFd")
    parser.add_argument("--only", action="append", default=[], metavar="ID",
                        help="只同步指定题目 id，可重复；不给则同步全部")
    parser.add_argument("--dry-run", action="store_true", help="只打印要发的请求，不真发")
    parser.add_argument("--no-pages", action="store_true", help="不写首页说明")
    args = parser.parse_args()
    DRY = args.dry_run

    url = os.environ.get("CTFD_URL", "http://localhost:8200").rstrip("/")
    token = os.environ.get("CTFD_TOKEN", "").strip()
    if not token:
        tfile = os.path.join(REPO, ".ctfd-token")
        if os.path.isfile(tfile):
            token = open(tfile, encoding="utf-8").read().strip()
    if not token and not DRY:
        sys.exit("缺少 API Token：把 token 写进仓库根的 .ctfd-token，或设环境变量 CTFD_TOKEN")

    envs = load_env()
    hints = load_hints()
    rows = load_manifest()
    if args.only:
        wanted = set(args.only)
        rows = [r for r in rows if r[0] in wanted]
        missing = wanted - {r[0] for r in rows}
        if missing:
            sys.exit("manifest 里没有这些题目：%s" % ", ".join(sorted(missing)))

    cs = os.environ.get("CODESPACE_NAME", "")
    sched = os.environ.get("SCHED_URL") or (
        "https://%s-8300.app.github.dev" % cs if cs else "http://localhost:8300")

    if not args.only and not args.no_pages:
        try:
            print("首页说明：%s" % sync_pages(url, token, sched))
        except ApiError as exc:
            print("首页说明：失败 %s" % exc)

    index = challenge_index(url, token)
    created = updated = skipped = failed = 0

    for cid_name, env_name, port, title in rows:
        try:
            meta = parse_challenge_yml(os.path.join(REPO, "challenges", cid_name, "challenge.yml"))
            name = meta["name"] or title or cid_name
            flag = envs.get(env_name, "")
            folder = os.path.join(REPO, "challenges", cid_name, "files")
            has_files = os.path.isdir(folder) and any(os.path.isfile(os.path.join(folder, n))
                                                      for n in os.listdir(folder))

            desc = meta["description"] or name
            desc += (
                "\n\n---\n\n"
                "**本题环境**（一题一实例，flag 每次启动随机生成）\n\n"
                "▶ [点此启动靶机](%s/deploy/%s)\n\n"
                "启动后回到[调度台](%s/)点「打开靶机」，或直接在浏览器访问 `https://<你的codespace>-%s.app.github.dev`。\n"
                "也可以命令行操作：`./start.sh %s`。\n"
                % (sched, cid_name, sched, port, cid_name)
            )
            if has_files:
                desc += "\n**附件**见下方文件列表（点击下载）。\n"

            payload = {
                "name": name,
                "category": meta["category"],
                "description": desc,
                "value": meta["value"],
                "type": "standard",
                "state": "visible",
            }

            if name in index:
                cid = index[name]
                # CTFd 的更新接口是 PATCH；它没有实现 PUT（会 404）
                api(url + "/api/v1/challenges/%d" % cid, token, "PATCH", payload)
                updated += 1
            else:
                api(url + "/api/v1/challenges", token, "POST", payload)
                created += 1
                index = challenge_index(url, token)
                cid = index.get(name)
                if cid is None and DRY:
                    cid = len(index) + 1          # dry-run 没有真 id，给个占位的
                    index[name] = cid
                if cid is None:
                    print("  ! 创建后找不到题目：%s" % name)
                    skipped += 1
                    continue

            bits = []
            if flag:
                bits.append("flag " + sync_flag(url, token, cid, flag))
            else:
                bits.append("缺少 %s，flag 未同步" % env_name)
                skipped += 1

            hint_state = sync_hints(url, token, cid, hints.get(cid_name) or [])
            if hint_state:
                bits.append("hint " + hint_state)

            file_state = sync_files(url, token, cid, folder)
            if file_state:
                bits.append("附件 " + file_state)

            print("  %-20s #%-3d %-12s %s" % (cid_name, cid, meta["difficulty"], "，".join(bits)))
        except ApiError as exc:
            failed += 1
            print("  ! %-18s 失败：%s" % (cid_name, exc))

    print("\n完成：新建 %d，更新 %d，跳过 %d，失败 %d。平台地址 %s"
          % (created, updated, skipped, failed, url))
    if failed:
        sys.exit(1)


if __name__ == "__main__":
    main()
