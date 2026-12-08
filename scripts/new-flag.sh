#!/bin/sh
set -e

cd "$(dirname "$0")/.."

if [ ! -f manifest.tsv ]; then
    echo "错误：找不到 manifest.tsv，无法确定题目列表。"
    echo "请确认脚本位于仓库根的 scripts/ 目录下。"
    exit 1
fi

gen() {
    printf 'flag{%s}' "$(head -c 12 /dev/urandom | od -An -tx1 | tr -d ' \n')"
}

tmp=".env.tmp"
: > "$tmp"

# 按 manifest.tsv 逐题生成，保证 env 变量名与 docker-compose.yml 里的一致
while IFS="$(printf '\t')" read -r id env port title; do
    [ "$id" = "id" ] && continue
    [ -z "$env" ] && continue
    printf '%s=%s\n' "$env" "$(gen)" >> "$tmp"
done < manifest.tsv

mv "$tmp" .env
chmod 600 .env
echo "已生成 $(grep -c '^FLAG_' .env) 个随机 flag 写入 .env"
