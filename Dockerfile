FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libzip-dev && docker-php-ext-install zip && rm -rf /var/lib/apt/lists/* \
 && sed -ri 's!/var/www/html!/opt/ciel/public!g' /etc/apache2/sites-available/*.conf \
 && printf '<Directory /opt/ciel/public>\nAllowOverride None\nRequire all granted\nOptions -Indexes\n</Directory>\n' > /etc/apache2/conf-available/ciel.conf && a2enconf ciel
WORKDIR /opt/ciel
COPY . .
RUN mkdir -p /data && chown www-data:www-data /data && printf 'upload_max_filesize=32M\npost_max_size=36M\nmemory_limit=192M\nmax_execution_time=60\nmax_input_vars=2000\nexpose_php=Off\n' > /usr/local/etc/php/conf.d/ciel.ini
ENV CIEL_DATA=/data
EXPOSE 80
HEALTHCHECK --interval=30s --timeout=4s --start-period=15s CMD php -r 'exit(@file_get_contents("http://127.0.0.1/?health=1") === "ok" ? 0 : 1);'
