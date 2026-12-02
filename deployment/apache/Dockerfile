FROM composer:2 AS composer
FROM php:8.4-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libicu-dev libwebp-dev libjpeg62-turbo-dev libpng-dev unzip openssl \
 && docker-php-ext-configure gd --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql intl gd pcntl exif \
 && a2enmod rewrite headers ssl \
 && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY site.conf /etc/apache2/sites-available/000-default.conf
COPY start.sh /usr/local/bin/wu-apache-test
RUN chmod 755 /usr/local/bin/wu-apache-test
CMD ["wu-apache-test"]
