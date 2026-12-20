#!/bin/sh
# Установка OpenCart внутри контейнера shop (один раз): docker compose exec shop sh /opt/scripts/install.sh
set -e
cd /var/www/html
php install/cli_install.php install \
  --username admin --password "$ADMIN_PASSWORD" --email admin@example.com \
  --http_server http://localhost:8059/ \
  --db_driver mysqli --db_hostname "$DB_HOST" --db_username "$DB_USER" --db_password "$DB_PASSWORD" \
  --db_database "$DB_NAME" --db_port 3306 --db_prefix oc_
cp config.php /var/www/config/config.php
cp admin/config.php /var/www/config/admin-config.php
rm -rf install
chown -R www-data:www-data /var/www/html
echo "OpenCart установлен"
