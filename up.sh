#!/bin/sh
# 一条命令开工：等 Docker → 起 CTFd → 起调度台 → 打印地址
#
#   ./up.sh          每天开工就跑这个
#   ./up.sh status   看现在起没起
#   ./up.sh stop     把平台和调度台都停掉
set -e
cd "$(dirname "$0")"

SCHED_PORT="${SCHED_PORT:-8300}"
CTFD_PORT="${CTFD_PORT:-8200}"
BASE=""
if [ -n "${CODESPACE_NAME:-}" ]; then BASE="https://${CODESPACE_NAME}"; fi

say() { printf '  %s\n' "$*"; }
ok()  { printf '  [ok] %s\n' "$*"; }
die() { printf '  [x]  %s\n' "$*" >&2; exit 1; }

wait_docker() {
    command -v docker >/dev/null 2>&1 || die "找不到 docker 命令"
    if docker info >/dev/null 2>&1; then return; fi
    say "等 Docker 起来（Codespace 刚醒时常要几秒）…"
    i=0
    while ! docker info >/dev/null 2>&1; do
        i=$((i + 1))
        [ "$i" -ge 40 ] && die "Docker 40 秒还没就绪。在终端敲 docker ps 看看，或重启 Codespace"
        sleep 1
    done
    ok "Docker 就绪"
}

wait_http() {
    # $1=url  $2=秒数  $3=描述
    i=0
    while [ "$i" -lt "$2" ]; do
        if curl -sf -m 2 -o /dev/null "$1"; then return 0; fi
        i=$((i + 1))
        sleep 1
    done
    return 1
}

sched_up() { curl -sf -m 2 -o /dev/null "http://127.0.0.1:${SCHED_PORT}/api/status" 2>/dev/null; }
ctfd_run() { [ -n "$(docker compose --profile ctfd ps -q ctfd 2>/dev/null)" ]; }

case "${1:-up}" in
status)
    wait_docker
    sched_up && ok "调度台在跑：端口 ${SCHED_PORT}" || say "调度台没起"
    ctfd_run && ok "CTFd 在跑：端口 ${CTFD_PORT}" || say "CTFd 没起"
    exit 0
    ;;
stop)
    wait_docker
    docker compose --profile ctfd stop ctfd >/dev/null 2>&1 && ok "CTFd 已停" || true
    pkill -f "scheduler/server.py" 2>/dev/null && ok "调度台已停" || say "调度台本来就没跑"
    exit 0
    ;;
esac

printf '\n== 启动 CTF 靶场 ==\n'
wait_docker

[ -f .env ] || { say "生成初始 flag…"; ./scripts/new-flag.sh >/dev/null; }

# ---- CTFd
if ctfd_run; then
    ok "CTFd 已在运行"
else
    say "起 CTFd（第一次要拉镜像，1~2 分钟）…"
    docker compose --profile ctfd up -d ctfd >/dev/null 2>&1 || die "CTFd 启动失败，看 docker compose logs ctfd"
fi
if wait_http "http://127.0.0.1:${CTFD_PORT}/" 90; then
    ok "CTFd 可访问"
else
    say "CTFd 还没响应，可能仍在初始化（不影响做题，稍后刷新）"
fi

# ---- 调度台
if sched_up; then
    ok "调度台已在运行"
else
    say "起调度台…"
    setsid sh scheduler/run.sh >/tmp/scheduler.log 2>&1 &
    if wait_http "http://127.0.0.1:${SCHED_PORT}/api/status" 15; then
        ok "调度台可访问"
    else
        die "调度台没起来，看 /tmp/scheduler.log"
    fi
fi

# ---- 地址
printf '\n== 好了 ==\n'
if [ -n "$BASE" ]; then
    say "调度台（从这里点启动靶机）："
    say "  ${BASE}-${SCHED_PORT}.app.github.dev"
    say "题库 / 提交 flag / 积分榜："
    say "  ${BASE}-${CTFD_PORT}.app.github.dev"
else
    say "调度台：http://localhost:${SCHED_PORT}"
    say "CTFd ：http://localhost:${CTFD_PORT}"
fi
say ""
say "端口第一次用要设成 Public：端口面板 → 右键该行 → 端口可见性 → 公开"
printf '\n'
