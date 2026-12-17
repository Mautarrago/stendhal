FROM php:8.3-apache
ENV MIDIA_STORAGE=/persist/midiatv PORT=8080
RUN sed -i 's/Listen 80$/Listen 8080/' /etc/apache2/ports.conf \
 && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:8080>/' /etc/apache2/sites-available/000-default.conf \
 && printf '%s\n' '<Directory /var/www/html>' '    Options -Indexes' '    AllowOverride All' '    Require all granted' '</Directory>' 'SetEnvIf X-Forwarded-Proto "^https$" HTTPS=on' > /etc/apache2/conf-available/midiatv.conf \
 && a2enconf midiatv \
 && printf '%s\n' 'upload_max_filesize=100M' 'post_max_size=105M' 'max_execution_time=180' 'max_input_time=180' 'expose_php=Off' 'session.cookie_httponly=1' 'session.cookie_secure=1' > /usr/local/etc/php/conf.d/midiatv.ini
COPY public/ /var/www/html/
COPY start.sh /usr/local/bin/midiatv-start
RUN chmod 755 /usr/local/bin/midiatv-start && for f in /var/www/html/*.php; do php -l "$f" || exit 1; done
COPY tests/operations.php /tmp/midiatv-operations-test.php
RUN php /tmp/midiatv-operations-test.php && rm /tmp/midiatv-operations-test.php
EXPOSE 8080
CMD ["/usr/local/bin/midiatv-start"]
