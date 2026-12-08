#!/bin/sh
set -e

cd "$(dirname "$0")"

if [ ! -f .env ]; then
    ./scripts/new-flag.sh
fi

show_list() {
    printf '%-20s %-6s %s\n' "题目" "端口" "标题"
    while IFS="$(printf '\t')" read -r id env port title; do
        [ "$id" = "id" ] && continue
        printf '%-20s %-6s %s\n' "$id" "$port" "$title"
    done < manifest.tsv
}

port_of() {
    while IFS="$(printf '\t')" read -r id env port title; do
        [ "$id" = "$1" ] && echo "$port" && return
    done < manifest.tsv
}

id="${1:-}"

case "$id" in
    "")
        echo "用法："
        echo "  ./start.sh list            列出全部题目与端口"
        echo "  ./start.sh <题目id>        只启动这一题（含依赖的数据库）"
        echo "  ./start.sh stop <题目id>   停止这一题"
        echo "  ./start.sh all             全部启动（吃内存，谨慎）"
        echo "  ./start.sh sched           启动网页调度台（端口 8300）"
        echo
        show_list
        ;;
    list)
        show_list
        ;;
    sched)
        exec sh scheduler/run.sh
        ;;
    all)
        docker compose --profile "*" up -d --build
        docker compose ps
        ;;
    stop)
        sid="${2:-}"
        [ -z "$sid" ] && echo "要停止哪一题？例如 ./start.sh stop c2-second-order" && exit 1
        docker compose --profile "$sid" stop "$sid"
        ;;
    *)
        if ! awk -F'\t' -v i="$id" '$1==i{f=1} END{exit !f}' manifest.tsv; then
            echo "没有这道题：$id"; echo; show_list; exit 1
        fi
        docker compose --profile "$id" up -d --build "$id"
        p="$(port_of "$id")"
        echo
        echo "已启动 $id → http://localhost:$p"
        echo "在 Codespaces 的「端口」面板把 $p 设为 Public 即可外部访问。"
        ;;
esac
