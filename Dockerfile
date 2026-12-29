FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite \
    && printf '<Directory /var/www/html>\n    Options FollowSymLinks\n    AllowOverride All\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/stepstyle.conf \
    && a2enconf stepstyle

WORKDIR /var/www/html

COPY . /var/www/html

RUN mkdir -p /opt/stepstyle-upload-seed /var/data/uploads /var/data/sessions \
    && cp -a /var/www/html/assets/uploads/. /opt/stepstyle-upload-seed/ \
    && rm -rf /var/www/html/assets/uploads \
    && ln -s /var/data/uploads /var/www/html/assets/uploads \
    && printf '%s\n' \
        'session.save_path = "/var/data/sessions"' \
        'session.cookie_secure = 1' \
        'session.cookie_httponly = 1' \
        'session.cookie_samesite = "Lax"' \
        > /usr/local/etc/php/conf.d/zz-render.ini

COPY docker/render-entrypoint.sh /usr/local/bin/stepstyle-entrypoint

RUN chmod 755 /usr/local/bin/stepstyle-entrypoint

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/stepstyle-entrypoint"]
