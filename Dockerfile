FROM php:8.4-apache
RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev \
 && docker-php-ext-install pdo_mysql mbstring && rm -rf /var/lib/apt/lists/* \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && sed -i 's#/var/www/html#/var/www/public#g' /etc/apache2/sites-available/000-default.conf \
 && mkdir /sessoes && chown www-data:www-data /sessoes \
 && printf 'session.save_path=/sessoes\nexpose_php=Off\n' > "$PHP_INI_DIR/conf.d/app.ini"
COPY app /var/www/app
COPY public /var/www/public
