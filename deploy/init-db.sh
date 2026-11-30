#!/bin/sh
set -eu
export MYSQL_PWD="$DTECH_DB_PASS"
db() { mysql --protocol=TCP -h "$DTECH_DB_HOST" -P "$DTECH_DB_PORT" -u "$DTECH_DB_USER" "$DTECH_DB_NAME" "$@"; }
i=0
until db -Nse 'SELECT 1' >/dev/null 2>&1; do
  i=$((i+1)); [ "$i" -lt 60 ] || { echo 'Database unavailable'; exit 1; }; sleep 2
done
count=$(db -Nse 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()')
if [ "$count" = 0 ]; then
  db < /var/www/html/deploy/production.sql
fi
db -Nse 'SELECT COUNT(*) FROM evolution_tiers' | grep -qx 4
db -Nse 'SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema=DATABASE() AND trigger_name IN ("users_init_stats","xp_logs_apply")' | grep -qx 2
echo 'DTech schema verified.'
if [ -n "${DTECH_ADMIN_PASSWORD:-}" ]; then
  php /var/www/html/deploy/create-admin.php
fi

if [ -n "${DTECH_ADMIN_RESET_PASSWORD:-}" ]; then
  php /var/www/html/deploy/reset-admin.php
else
  echo 'Administrator recovery not requested.'
fi
