FROM php:8.3-apache-bookworm

RUN docker-php-ext-install pdo_mysql \
    && php -r 'exit(extension_loaded("mbstring") ? 0 : 1);' \
    && a2enmod rewrite \
    && cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

COPY apache.conf /etc/apache2/sites-available/000-default.conf
COPY check.php /opt/check.php
