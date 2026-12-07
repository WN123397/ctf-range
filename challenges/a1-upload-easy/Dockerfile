FROM php:7.4-apache

COPY src/ /var/www/html/
COPY entrypoint.sh /entrypoint.sh
COPY apache-allowoverride.conf /etc/apache2/conf-available/allowoverride.conf

RUN a2enconf allowoverride \
 && mkdir -p /var/www/html/uploads \
 && chmod +x /entrypoint.sh \
 && chown -R www-data:www-data /var/www/html

EXPOSE 80
CMD ["/entrypoint.sh"]
