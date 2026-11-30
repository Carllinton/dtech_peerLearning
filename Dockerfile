FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev default-mysql-client \
    && docker-php-ext-install mysqli mbstring \
    && rm -rf /var/lib/apt/lists/*
RUN printf '%s\n' '<Directory /var/www/html>' 'AllowOverride None' 'Require all granted' 'Options -Indexes' '</Directory>' '<DirectoryMatch "^/var/www/html/(config|includes|deploy|migrations|tests)(/|$)">' 'Require all denied' '</DirectoryMatch>' '<FilesMatch "(^\\.|\\.(sql|md|sh|zip|log|env)$|^Dockerfile$)">' 'Require all denied' '</FilesMatch>' > /etc/apache2/conf-available/dtech.conf \
    && a2enconf dtech
COPY . /var/www/html/
COPY deploy/start.sh /usr/local/bin/dtech-start
RUN chmod +x /usr/local/bin/dtech-start
ENV DTECH_BASE_URL=/
EXPOSE 8080
CMD ["/usr/local/bin/dtech-start"]
