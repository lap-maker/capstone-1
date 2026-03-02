FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-progress --no-scripts --prefer-dist

COPY . .
RUN composer install --no-dev --no-progress --optimize-autoloader

FROM php:8.4-apache

WORKDIR /var/www/html

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public \
    COMPOSER_ALLOW_SUPERUSER=1

COPY --from=vendor /app /var/www/html

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        curl \
        libpng-dev \
        libzip-dev \
        unzip \
    && docker-php-ext-install pdo_mysql \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY docker/vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/startup.sh /usr/local/bin/startup.sh

RUN chmod +x /usr/local/bin/startup.sh \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80

ENTRYPOINT ["startup.sh"]
CMD ["apache2-foreground"]
