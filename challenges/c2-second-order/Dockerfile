FROM php:7.4-apache

RUN docker-php-ext-install mysqli \
 && php -m | grep -qi '^mysqli$'

COPY src/ /var/www/html/
COPY entrypoint.sh /usr/local/bin/entrypoint.sh
COPY ensure_schema.php /usr/local/bin/ensure_schema.php

RUN chmod +x /usr/local/bin/entrypoint.sh \
 && chown -R www-data:www-data /var/www/html

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
