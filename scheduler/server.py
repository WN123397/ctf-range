#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""ctf-range 轻量调度服务（零第三方依赖，只用标准库）

它补的是「调度层」这一环：
  1. 点一下就部署某道题：生成随机 flag → 写 .env → docker compose up → 同步到 CTFd
  2. 展示每道题的状态、剩余时间、访问地址
  3. 超过 TTL 自动停容器，避免白占资源

启动：
    python3 scheduler/server.py          # 默认监听 8300

环境变量：
    SCHED_PORT           监听端口，默认 8300
    RANGE_TTL_MINUTES    单题存活分钟数，默认 60
    CODESPACE_NAME       Codespaces 里自动存在，用来拼公网地址
"""

import json
import os
import secrets
import socket
import subprocess
import sys
import threading
import time
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import parse_qs, quote, urlparse

REPO = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
STATE_FILE = os.path.join(REPO, "var", "deploy-state.json")
ENV_FILE = os.path.join(REPO, ".env")
PORT = int(os.environ.get("SCHED_PORT", "8300"))
CTFD_PORT = int(os.environ.get("CTFD_PORT", "8200"))
TTL = int(os.environ.get("RANGE_TTL_MINUTES", "60")) * 60
CODESPACE = os.environ.get("CODESPACE_NAME", "")
LOCK = threading.Lock()


# ---------------------------------------------------------------- 数据加载

def load_manifest():
    """id -> {env, port, title}，保持 manifest 里的顺序。"""
    items = {}
    path = os.path.join(REPO, "manifest.tsv")
    with open(path, encoding="utf-8") as fh:
        for line in fh:
            parts = line.rstrip("\n").split("\t")
            if len(parts) < 4 or parts[0] == "id":
                continue
            items[parts[0]] = {"env": parts[1], "port": parts[2], "title": parts[3]}
    return items


CHALLENGES = load_manifest()


def load_state():
    if os.path.isfile(STATE_FILE):
        try:
            with open(STATE_FILE, encoding="utf-8") as fh:
                return json.load(fh)
        except (ValueError, OSError):
            return {}
    return {}


def save_state(state):
    os.makedirs(os.path.dirname(STATE_FILE), exist_ok=True)
    tmp = STATE_FILE + ".tmp"
    with open(tmp, "w", encoding="utf-8") as fh:
        json.dump(state, fh, ensure_ascii=False, indent=2)
    os.replace(tmp, STATE_FILE)


def set_state(cid, payload):
    with LOCK:
        state = load_state()
        state[cid] = payload
        save_state(state)


# ---------------------------------------------------------------- 动作

def gen_flag():
    return "flag{%s}" % secrets.token_hex(12)


def write_env(name, value):
    """把 .env 里某一项改成新值，其他项原样保留。"""
    lines = []
    if os.path.isfile(ENV_FILE):
        with open(ENV_FILE, encoding="utf-8") as fh:
            lines = fh.read().splitlines()
    out, done = [], False
    for line in lines:
        if line.startswith(name + "="):
            out.append("%s=%s" % (name, value))
            done = True
        else:
            out.append(line)
    if not done:
        out.append("%s=%s" % (name, value))
    with open(ENV_FILE, "w", encoding="utf-8", newline="\n") as fh:
        fh.write("\n".join(out) + "\n")


def compose(args, timeout=1200):
    cmd = ["docker", "compose"] + args
    try:
        proc = subprocess.run(cmd, cwd=REPO, capture_output=True, text=True, timeout=timeout)
        return proc.returncode, (proc.stdout or "") + (proc.stderr or "")
    except subprocess.TimeoutExpired:
        return 1, "docker compose 超时（%s）" % " ".join(args)
    except FileNotFoundError:
        return 1, "找不到 docker 命令"


def ctfd_alive():
    """只探端口，不做 HTTP 请求——够快，render 里可以随便调。"""
    try:
        with socket.create_connection(("127.0.0.1", CTFD_PORT), timeout=0.3):
            return True
    except OSError:
        return False


def ensure_ctfd():
    """CTFd 没起就顺手拉起来（后台线程，不拖慢调度台启动）。

    这样每天只需要跑一条命令，不用记「先起 CTFd」这个顺序。
    """
    for attempt in range(3):
        if ctfd_alive():
            return
        if attempt:
            time.sleep(5)
        rc, out = compose(["--profile", "ctfd", "up", "-d", "ctfd"], timeout=900)
        if rc != 0:
            print("[ctfd] 启动失败：%s" % out[-300:])
            continue
        for _ in range(60):
            if ctfd_alive():
                print("[ctfd] 已就绪")
                return
            time.sleep(2)
        print("[ctfd] 容器起来了但端口没通，看 docker compose logs ctfd")


def sync_ctfd(cid):
    """把这道题的 flag 同步到 CTFd；CTFd 没起也不影响靶机运行。"""
    token_file = os.path.join(REPO, ".ctfd-token")
    if not os.path.isfile(token_file):
        return "跳过（没有 .ctfd-token）"
    try:
        proc = subprocess.run(
            ["python3", os.path.join(REPO, "scripts", "sync-ctfd.py"), "--only", cid],
            cwd=REPO, capture_output=True, text=True, timeout=120,
        )
        if proc.returncode != 0:
            return "同步失败：%s" % (proc.stderr or proc.stdout)[-200:]
        return "已同步"
    except (subprocess.TimeoutExpired, FileNotFoundError) as exc:
        return "同步异常：%s" % exc


def deploy_worker(cid):
    info = CHALLENGES[cid]
    flag = gen_flag()
    write_env(info["env"], flag)

    rc, out = compose(["--profile", cid, "up", "-d", "--build", "--force-recreate"])
    if rc != 0:
        set_state(cid, {"status": "error", "port": info["port"],
                        "error": out[-1200:], "at": int(time.time())})
        return

    note = sync_ctfd(cid)
    set_state(cid, {"status": "running", "port": info["port"], "flag": flag,
                    "started": int(time.time()), "note": note})


def stop_worker(cid, reason="manual"):
    compose(["--profile", cid, "stop", cid])
    state = load_state()
    prev = state.get(cid, {})
    prev["status"] = "stopped"
    prev["stopped_at"] = int(time.time())
    prev["reason"] = reason
    prev.pop("started", None)
    set_state(cid, prev)


def url_for(port):
    if CODESPACE:
        return "https://%s-%s.app.github.dev" % (CODESPACE, port)
    return "http://localhost:%s" % port


# ---------------------------------------------------------------- 回收线程

def reaper():
    while True:
        time.sleep(60)
        now = int(time.time())
        for cid, item in load_state().items():
            if item.get("status") == "running" and item.get("started"):
                if now - item["started"] > TTL:
                    print("[reap] %s 超过 %d 分钟，自动停止" % (cid, TTL // 60))
                    stop_worker(cid, reason="timeout")


# ---------------------------------------------------------------- 页面

PAGE = """<!DOCTYPE html>
<html lang="zh-CN"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>靶机调度台</title>
{refresh}
<style>
  :root {{ color-scheme: dark; }}
  body {{ margin:0; background:#12151c; color:#dfe4ee; font:14px/1.6 -apple-system,"Segoe UI","Microsoft YaHei",sans-serif; }}
  .wrap {{ max-width:1000px; margin:0 auto; padding:28px 20px 60px; }}
  h1 {{ font-size:20px; margin:0 0 4px; }}
  .sub {{ color:#8a93a8; font-size:13px; margin-bottom:20px; }}
  .msg {{ background:#1b2430; border-left:3px solid #3b82f6; padding:10px 14px; border-radius:4px; margin-bottom:16px; }}
  table {{ width:100%; border-collapse:collapse; background:#171b24; border-radius:8px; overflow:hidden; }}
  th,td {{ text-align:left; padding:10px 12px; border-bottom:1px solid #232936; font-size:13px; }}
  th {{ background:#1d2330; color:#9aa4b8; font-weight:600; font-size:12px; letter-spacing:.4px; }}
  tr:last-child td {{ border-bottom:none; }}
  .tag {{ display:inline-block; padding:1px 8px; border-radius:10px; font-size:12px; }}
  .s-stopped {{ background:#252b38; color:#8a93a8; }}
  .s-building {{ background:#3a2f13; color:#f0b429; }}
  .s-running {{ background:#12331f; color:#3ddc84; }}
  .s-error {{ background:#3a1a1a; color:#f87171; }}
  a.btn {{ display:inline-block; padding:3px 12px; border-radius:5px; text-decoration:none; font-size:12px; margin-right:6px; }}
  a.go {{ background:#2563eb; color:#fff; }}
  a.stop {{ background:#333a48; color:#c6cede; }}
  .muted {{ color:#8a93a8; }}
  .err {{ color:#f87171; font-size:12px; white-space:pre-wrap; }}
  code {{ background:#232936; padding:1px 6px; border-radius:4px; font-size:12px; }}
  .nav {{ background:#171b24; border:1px solid #232936; border-radius:8px; padding:9px 14px; margin-bottom:16px; font-size:13px; }}
  .nav a {{ color:#60a5fa; text-decoration:none; }}
  .nav a:hover {{ text-decoration:underline; }}
  .nav .off {{ color:#f0b429; }}
  .nav .on {{ color:#3ddc84; }}
</style></head><body><div class="wrap">
<h1>靶机调度台</h1>
<div class="sub">点「启动」即分配一台干净实例，flag 每次随机生成并同步到 CTFd；{ttl} 分钟后自动回收。</div>
{nav}
{msg}
<table>
<tr><th style="width:86px">状态</th><th>题目</th><th style="width:70px">端口</th><th style="width:150px">剩余</th><th style="width:190px">操作</th></tr>
{rows}
</table>
</div></body></html>
"""

ROW = """<tr>
  <td><span class="tag s-{status}">{status_text}</span></td>
  <td><b>{title}</b><div class="muted">{cid}</div>{extra}</td>
  <td><code>{port}</code></td>
  <td class="muted">{remain}</td>
  <td>{actions}</td>
</tr>"""


def render(message=""):
    state = load_state()
    now = int(time.time())
    rows, busy = [], False
    for cid, info in CHALLENGES.items():
        item = state.get(cid, {})
        status = item.get("status", "stopped")
        port = info["port"]
        remain, actions, extra = "—", "", ""

        if status == "building":
            busy = True
            status_text = "启动中"
            remain = "首次构建较慢"
            actions = '<span class="muted">请稍候…</span>'
        elif status == "running":
            status_text = "运行中"
            left = TTL - (now - item.get("started", now))
            remain = "%d 分钟" % max(0, left // 60)
            actions = ('<a class="btn go" href="%s" target="_blank">打开靶机</a>'
                       '<a class="btn stop" href="/stop/%s">停止</a>') % (url_for(port), cid)
            if item.get("note"):
                extra = '<div class="muted">CTFd：%s</div>' % item["note"]
        elif status == "error":
            status_text = "失败"
            remain = "—"
            actions = '<a class="btn go" href="/deploy/%s">重试</a>' % cid
            extra = '<div class="err">%s</div>' % (item.get("error", "")[-400:])
        else:
            status_text = "未启动"
            actions = '<a class="btn go" href="/deploy/%s">启动</a>' % cid

        rows.append(ROW.format(status=status, status_text=status_text, title=info["title"],
                               cid=cid, extra=extra, port=port, remain=remain, actions=actions))

    msg_html = '<div class="msg">%s</div>' % message if message else ""
    refresh = '<meta http-equiv="refresh" content="5">' if busy else ""

    ctfd = url_for(CTFD_PORT)
    if ctfd_alive():
        nav = ('<div class="nav">题库：<a href="%s" target="_blank">CTFd</a>'
               ' &nbsp;·&nbsp; <a href="%s/scoreboard" target="_blank">积分榜</a>'
               ' &nbsp;<span class="on">● 平台在线</span></div>') % (ctfd, ctfd)
    else:
        nav = ('<div class="nav">题库：<a href="%s" target="_blank">CTFd</a>'
               ' &nbsp;<span class="off">● 平台启动中，本页会自动刷新</span></div>' % ctfd)
        refresh = refresh or '<meta http-equiv="refresh" content="10">'

    return PAGE.format(refresh=refresh, msg=msg_html, nav=nav, ttl=TTL // 60,
                       rows="\n".join(rows)).encode("utf-8")


# ---------------------------------------------------------------- HTTP

class Handler(BaseHTTPRequestHandler):
    server_version = "ctf-range-sched/1.0"

    def log_message(self, fmt, *args):
        print("[http] " + fmt % args)

    def _send(self, body, code=200, ctype="text/html; charset=utf-8"):
        if isinstance(body, str):
            body = body.encode("utf-8")
        self.send_response(code)
        self.send_header("Content-Type", ctype)
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def _redirect(self, location):
        self.send_response(302)
        self.send_header("Location", location)
        self.end_headers()

    def do_GET(self):
        path = urlparse(self.path).path
        parts = [p for p in path.split("/") if p]

        if path == "/":
            qs = parse_qs(urlparse(self.path).query)
            return self._send(render(qs.get("msg", [""])[0]))

        if path == "/api/status":
            data = {"ttl_minutes": TTL // 60,
                    "ctfd": url_for(CTFD_PORT), "ctfd_alive": ctfd_alive(),
                    "challenges": []}
            state = load_state()
            for cid, info in CHALLENGES.items():
                item = state.get(cid, {})
                data["challenges"].append({
                    "id": cid, "title": info["title"], "port": int(info["port"]),
                    "status": item.get("status", "stopped"),
                    "url": url_for(info["port"]) if item.get("status") == "running" else None,
                })
            return self._send(json.dumps(data, ensure_ascii=False, indent=2),
                              ctype="application/json; charset=utf-8")

        if len(parts) >= 2 and parts[0] in ("deploy", "stop"):
            cid, action = parts[1], parts[0]
            if cid not in CHALLENGES:
                return self._send(render("没有这道题：%s" % cid), 404)

            if action == "deploy":
                with LOCK:
                    state = load_state()
                    cur = state.get(cid, {}).get("status")
                    if cur == "building":
                        return self._redirect("/?msg=%s" % quote("正在启动，请稍候"))
                    state[cid] = {"status": "building", "port": CHALLENGES[cid]["port"]}
                    save_state(state)
                threading.Thread(target=deploy_worker, args=(cid,), daemon=True).start()
                return self._redirect("/")

            if action == "stop":
                threading.Thread(target=stop_worker, args=(cid,), daemon=True).start()
                return self._redirect("/")

        return self._send(render("页面不存在"), 404)


def main():
    try:
        sys.stdout.reconfigure(line_buffering=True)   # 重定向到日志文件时也能实时看到
    except (AttributeError, ValueError):
        pass
    print("靶机调度台：%s" % url_for(PORT))
    print("题库（CTFd）：%s" % url_for(CTFD_PORT))
    print("题目数：%d   单题存活：%d 分钟" % (len(CHALLENGES), TTL // 60))
    if not CODESPACE:
        print("提示：没检测到 CODESPACE_NAME，访问地址会用 localhost")
    threading.Thread(target=reaper, daemon=True).start()
    threading.Thread(target=ensure_ctfd, daemon=True).start()
    httpd = ThreadingHTTPServer(("0.0.0.0", PORT), Handler)
    try:
        httpd.serve_forever()
    except KeyboardInterrupt:
        print("\n已退出")


if __name__ == "__main__":
    main()
