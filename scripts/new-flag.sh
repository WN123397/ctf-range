#!/bin/sh
set -e

gen() {
    printf 'flag{%s}' "$(head -c 12 /dev/urandom | od -An -tx1 | tr -d ' \n')"
}

cat > .env <<EOF
FLAG_A1=$(gen)
FLAG_C1=$(gen)
EOF

chmod 600 .env
echo "已生成随机 flag 写入 .env"
grep -o 'flag{[0-9a-f]*}' .env | sed 's/^/  /'
