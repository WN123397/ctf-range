#!/bin/sh
set -e

FLAG="${FLAG:-flag{local_dev_only}}"

printf '%s' "$FLAG" > /flag
chown root:www-data /flag
chmod 440 /flag

php /usr/local/bin/ensure_schema.php

exec apache2-foreground
