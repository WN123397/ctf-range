#!/usr/bin/env python3
"""把 challenges/*/challenge.yml 同步进本地 CTFd（幂等，可反复运行）。

用法：
    ./scripts/start-ctfd.sh                 # 起 CTFd
    # 浏览器打开 http://localhost:8200 完成 Setup，然后 Admin -> Settings -> Access Tokens 生成 token
    echo '<你的 token>' > .ctfd-token
    python3 scripts/sync-ctfd.py            # 导入全部题目

之后每次重跑 ./scripts/new-flag.sh 换了 flag，再跑一次本脚本即可把 CTFd 里的
flag 一起更新（按题目名匹配，已存在的题会更新而不是重复创建）。
"""

import argparse
import json
import os
import sys
import urllib.error
import urllib.request

REPO = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))


def api(url, token, method="GET", payload=None):
    data = json.dumps(payload).encode("utf-8") if payload is not None else None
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
        raise SystemExit("[%s %s] HTTP %s: %s" % (method, url, exc.code, detail[:400]))
    except urllib.error.URLError as exc:
        raise SystemExit("连不上 CTFd（%s）：%s" % (url, exc.reason))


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


def challenge_index(url, token):
    res = api(url + "/api/v1/challenges?view=admin", token)
    data = res.get("data") or []
    if isinstance(data, dict):
        data = data.get("data") or []
    return {c.get("name"): c.get("id") for c in data if isinstance(c, dict)}


def sync_flag(url, token, cid, content):
    res = api(url + "/api/v1/flags?challenge_id=%d" % cid, token)
    flags = res.get("data") or []
    if isinstance(flags, dict):
        flags = flags.get("data") or []
    if flags:
        fid = flags[0].get("id")
        api(url + "/api/v1/flags/%d" % fid, token, "PUT",
            {"challenge_id": cid, "type": "static", "content": content})
        return "updated"
    api(url + "/api/v1/flags", token, "POST",
        {"challenge_id": cid, "type": "static", "content": content})
    return "created"


def main():
    parser = argparse.ArgumentParser(description="把题目同步进本地 CTFd")
    parser.add_argument("--only", action="append", default=[], metavar="ID",
                        help="只同步指定题目 id，可重复；不给则同步全部")
    args = parser.parse_args()

    url = os.environ.get("CTFD_URL", "http://localhost:8200").rstrip("/")
    token = os.environ.get("CTFD_TOKEN", "").strip()
    if not token:
        tfile = os.path.join(REPO, ".ctfd-token")
        if os.path.isfile(tfile):
            token = open(tfile, encoding="utf-8").read().strip()
    if not token:
        sys.exit("缺少 API Token：把 token 写进仓库根的 .ctfd-token，或设环境变量 CTFD_TOKEN")

    envs = load_env()
    rows = load_manifest()
    if args.only:
        wanted = set(args.only)
        rows = [r for r in rows if r[0] in wanted]
        missing = wanted - {r[0] for r in rows}
        if missing:
            sys.exit("manifest 里没有这些题目：%s" % ", ".join(sorted(missing)))
    index = challenge_index(url, token)

    created = updated = skipped = 0
    for cid_name, env_name, port, title in rows:
        meta = parse_challenge_yml(os.path.join(REPO, "challenges", cid_name, "challenge.yml"))
        name = meta["name"] or title or cid_name
        flag = envs.get(env_name, "")

        cs = os.environ.get("CODESPACE_NAME", "")
        sched = os.environ.get("SCHED_URL") or (
            "https://%s-8300.app.github.dev" % cs if cs else "http://localhost:8300")

        desc = meta["description"] or name
        desc += (
            "\n\n---\n\n"
            "**本题环境**（一题一实例，flag 每次启动随机生成）\n\n"
            "▶ [点此启动靶机](%s/deploy/%s)\n\n"
            "启动后回到[调度台](%s/)点「打开靶机」，或直接在浏览器访问 `https://<你的codespace>-%s.app.github.dev`。\n"
            "也可以命令行操作：`./start.sh %s`。\n"
            % (sched, cid_name, sched, port, cid_name)
        )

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
            api(url + "/api/v1/challenges/%d" % cid, token, "PUT", payload)
            updated += 1
        else:
            api(url + "/api/v1/challenges", token, "POST", payload)
            created += 1
            index = challenge_index(url, token)
            cid = index.get(name)
            if cid is None:
                print("  ! 创建后找不到题目：%s" % name)
                skipped += 1
                continue

        if flag:
            state = sync_flag(url, token, cid, flag)
            print("  %-20s #%-3d %-12s %s" % (cid_name, cid, meta["difficulty"], state))
        else:
            print("  %-20s #%-3d 缺少 %s，flag 未同步" % (cid_name, cid, env_name))
            skipped += 1

    print("\n完成：新建 %d，更新 %d，跳过 %d。平台地址 %s" % (created, updated, skipped, url))


if __name__ == "__main__":
    main()
