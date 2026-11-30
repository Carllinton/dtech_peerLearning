#!/bin/sh
set -eu
port="${PORT:-8080}"
sed -i "s/^Listen 80$/Listen ${port}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${port}>/" /etc/apache2/sites-available/000-default.conf
# PHP runs with the prefork MPM; disable conflicting worker MPMs.
a2dismod mpm_event mpm_worker
a2enmod mpm_prefork
apache2ctl configtest
exec apache2-foreground
