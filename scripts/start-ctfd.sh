#!/bin/sh
# 启动本地 CTFd（题库 / 题面 / 提交 flag / 积分榜）
# 靶机不在这里起，仍然用 ./start.sh <题目id>
set -e

cd "$(dirname "$0")/.."

if ! docker compose version >/dev/null 2>&1; then
    echo "错误：没有可用的 docker compose。" >&2
    exit 1
fi

docker compose --profile ctfd up -d ctfd

echo
echo "CTFd 正在启动：http://localhost:8200"
echo "首次打开会进入 Setup 页面，创建管理员账号（随便填，本地用）。"
echo
echo "初始化完成后："
echo "  1. 右上 Admin -> Settings -> Access Tokens -> 生成一个 token"
echo "  2. echo '<token>' > .ctfd-token"
echo "  3. python3 scripts/sync-ctfd.py"
echo
echo "停止：docker compose --profile ctfd stop ctfd"
