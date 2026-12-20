FROM php:8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev unzip default-mysql-client \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j"$(nproc)" gd zip mysqli pdo_mysql opcache pcntl \
 && pecl install redis && docker-php-ext-enable redis \
 && a2enmod rewrite \
 && rm -rf /var/lib/apt/lists/*

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-shop.ini

# OpenCart 4.1.0.4 из официального релиза (архив кладётся рядом, см. README)
COPY docker/opencart-4.1.0.4.zip /tmp/opencart.zip
RUN unzip -q /tmp/opencart.zip 'upload/*' -d /tmp/oc \
 && cp -a /tmp/oc/upload/. /var/www/html/ \
 && mv /var/www/html/config-dist.php /var/www/html/config.php \
 && mv /var/www/html/admin/config-dist.php /var/www/html/admin/config.php \
 && mv /var/www/html/.htaccess.txt /var/www/html/.htaccess \
 && rm -rf /tmp/oc /tmp/opencart.zip

# картинки товаров спортивного магазина, очередь задач и стенд замеров
COPY seed/images/ /var/www/html/image/catalog/sport/
COPY queue/ /opt/queue/
COPY scripts/ /opt/scripts/
COPY bench/ /var/www/html/bench/
COPY docker/entrypoint.sh /usr/local/bin/oc-entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/oc-entrypoint && chmod +x /usr/local/bin/oc-entrypoint && chown -R www-data:www-data /var/www/html
ENTRYPOINT ["oc-entrypoint"]
CMD ["apache2-foreground"]
