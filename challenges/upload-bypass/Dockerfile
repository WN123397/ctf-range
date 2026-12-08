FROM php:7.4-apache

COPY apache-allowoverride.conf /etc/apache2/conf-available/allowoverride.conf
RUN a2enconf allowoverride

COPY apache-php5.conf /etc/apache2/conf-available/php5.conf
RUN a2enconf php5

COPY src/ /var/www/html/
COPY entrypoint.sh /usr/local/bin/entrypoint.sh

RUN chmod +x /usr/local/bin/entrypoint.sh \
 && chown -R www-data:www-data /var/www/html

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
