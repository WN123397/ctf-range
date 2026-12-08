#!/bin/sh
set -e

FLAG="${FLAG:-flag{local_dev_only}}"

printf '%s' "$FLAG" > /flag
chown root:www-data /flag
chmod 440 /flag

printf '%s' "$FLAG" > /var/www/html/flag.txt
chown www-data:www-data /var/www/html/flag.txt
chmod 644 /var/www/html/flag.txt

exec apache2-foreground
