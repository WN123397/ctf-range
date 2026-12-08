#!/bin/sh
set -e

php /usr/local/bin/ensure_schema.php

exec apache2-foreground
