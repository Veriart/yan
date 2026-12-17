FROM php:8.4-apache

RUN docker-php-ext-install pdo pdo_mysql mysqli \
    && a2enmod rewrite headers

RUN { \
    echo 'upload_max_filesize = 16M'; \
    echo 'post_max_size = 20M'; \
    echo 'memory_limit = 256M'; \
    echo 'date.timezone = Asia/Jakarta'; \
    echo 'display_errors = Off'; \
    echo 'log_errors = On'; \
    echo 'expose_php = Off'; \
    echo 'session.cookie_httponly = 1'; \
    echo 'session.use_strict_mode = 1'; \
    echo 'session.cookie_samesite = Lax'; \
} > /usr/local/etc/php/conf.d/yan-custom.ini

RUN { \
    echo '<Directory /var/www/html>'; \
    echo '    AllowOverride All'; \
    echo '    Require all granted'; \
    echo '</Directory>'; \
} > /etc/apache2/conf-available/yan-override.conf \
    && a2enconf yan-override

WORKDIR /var/www/html

COPY . /var/www/html

RUN mkdir -p /var/www/html/uploads/gallery \
    && chown -R www-data:www-data /var/www/html/uploads
