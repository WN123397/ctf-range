#!/bin/sh
set -e

cd "$(dirname "$0")"

if [ ! -f .env ]; then
    ./scripts/new-flag.sh
fi

docker compose up -d --build
echo
docker compose ps
echo
echo "A1 头像上传   http://localhost:8101"
echo "C1 商品搜索   http://localhost:8102"
echo
echo "在 Codespaces 里，到「端口」面板把这两个端口设为公开，即可用外部地址访问。"
