FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install mysqli mbstring \
    && rm -rf /var/lib/apt/lists/* \
    && printf '<Directory /var/www/html>\nAllowOverride All\nRequire all granted\n</Directory>\n' > /etc/apache2/conf-available/dtech.conf \
    && a2enconf dtech
COPY . /var/www/html/
COPY deploy/start.sh /usr/local/bin/dtech-start
RUN chmod +x /usr/local/bin/dtech-start
ENV DTECH_BASE_URL=/
EXPOSE 8080
CMD ["/usr/local/bin/dtech-start"]
