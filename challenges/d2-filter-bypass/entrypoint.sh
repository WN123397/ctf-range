#!/bin/sh
set -e

FLAG="${FLAG:-flag{local_dev_only}}"

printf '%s' "$FLAG" > /flag
chown root:www-data /flag
chmod 440 /flag
sed -i "s|__FLAG__|$FLAG|g" /var/www/html/pages/secret.php

exec apache2-foreground
