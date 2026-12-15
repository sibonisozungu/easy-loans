FROM php:8.2-apache

RUN apt-get update && apt-get install -y --no-install-recommends libpng-dev libjpeg-dev libfreetype6-dev libzip-dev unzip \
    && docker-php-ext-configure gd --with-jpeg --with-freetype \
    && docker-php-ext-install pdo pdo_mysql gd \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite headers \
    && sed -ri 's!/var/www/html!/var/www/app/public!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -ri 's!<Directory /var/www/>!<Directory /var/www/app/public/>!' /etc/apache2/apache2.conf \
    && sed -ri '/<Directory \/var\/www\/app\/public\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

RUN { echo 'upload_max_filesize=6M'; echo 'post_max_size=8M'; echo 'file_uploads=On'; } > /usr/local/etc/php/conf.d/uploads.ini

WORKDIR /var/www/app
