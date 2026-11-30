FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libsqlite3-dev \
    && docker-php-ext-install pdo_sqlite \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public APP_DB=/var/lib/gamehub/gamehub.sqlite
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && printf '<Directory /var/www/html/public>\nAllowOverride All\nRequire all granted\n</Directory>\n' > /etc/apache2/conf-available/gamehub.conf \
    && a2enconf gamehub
COPY . /var/www/html
COPY docker/entrypoint.sh /usr/local/bin/gamehub-entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/gamehub-entrypoint && chmod +x /usr/local/bin/gamehub-entrypoint
ENTRYPOINT ["gamehub-entrypoint"]
CMD ["apache2-foreground"]
