#!/bin/sh
set -e

if [ -z "$FLAG" ]; then
    FLAG="flag{local_dev_only}"
fi

printf '%s' "$FLAG" > /flag
chown root:www-data /flag
chmod 440 /flag

exec apache2-foreground
