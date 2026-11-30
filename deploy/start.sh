#!/bin/sh
set -eu
port="${PORT:-8080}"
sed -i "s/^Listen 80$/Listen ${port}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${port}>/" /etc/apache2/sites-available/000-default.conf
# PHP runs with the prefork MPM; disable conflicting worker MPMs.
a2dismod mpm_event mpm_worker
a2enmod mpm_prefork
apache2ctl configtest
# Recover only when the operator has supplied a temporary password.
if [ -n "${DTECH_ADMIN_RESET_PASSWORD:-}" ]; then
  php /var/www/html/deploy/reset-admin.php
else
  echo 'Administrator recovery variable is empty or unset.'
fi
# Populate showcase records only when explicitly enabled.
if [ "${DTECH_SEED_DEMO:-}" = "1" ]; then
  php /var/www/html/deploy/seed-demo.php
fi
exec apache2-foreground
