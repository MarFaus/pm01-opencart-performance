#!/bin/bash
# Установка OpenCart 4.1.0.4 в WSL Ubuntu 22.04 (запуск от root).
# Ставит php8.3-gd/zip/redis/mysql и redis-server, создаёт БД opencart и пользователя oc_user,
# распаковывает OpenCart в /var/www/opencart, запускает CLI-установщик и сайт nginx на :8059.
# Пароли берутся из файлов рядом со скриптом (db_pass.txt, admin_pass.txt), в репозиторий не попадают.
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
ZIP="${ZIP:-$HERE/opencart.zip}"
DB_PASS="$(tr -d '\r\n' < "$HERE/db_pass.txt")"
ADMIN_PASS="$(tr -d '\r\n' < "$HERE/admin_pass.txt")"

export DEBIAN_FRONTEND=noninteractive
apt-get install -y php8.3-gd php8.3-zip php8.3-redis php8.3-mysql php8.3-curl php8.3-mbstring php8.3-xml redis-server unzip >/dev/null
service redis-server start
service mysql start

mysql <<SQL
CREATE DATABASE IF NOT EXISTS opencart CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'oc_user'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON opencart.* TO 'oc_user'@'localhost';
FLUSH PRIVILEGES;
SQL

rm -rf /tmp/oc && mkdir -p /tmp/oc && unzip -q "$ZIP" 'upload/*' -d /tmp/oc
mkdir -p /var/www/opencart && cp -a /tmp/oc/upload/. /var/www/opencart/
cd /var/www/opencart
mv -f config-dist.php config.php; mv -f admin/config-dist.php admin/config.php; mv -f .htaccess.txt .htaccess
php install/cli_install.php install \
  --username admin --password "$ADMIN_PASS" --email admin@example.com \
  --http_server http://localhost:8059/ \
  --db_driver mysqli --db_hostname localhost --db_username oc_user --db_password "$DB_PASS" \
  --db_database opencart --db_port 3306 --db_prefix oc_
rm -rf install
chown -R www-data:www-data /var/www/opencart

cat > /etc/nginx/sites-available/opencart <<'NGINX'
server {
    listen 8059;
    root /var/www/opencart;
    index index.php;
    client_max_body_size 16m;

    location / { try_files $uri $uri/ @opencart; }
    location @opencart { rewrite ^/(.+)$ /index.php?_route_=$1 last; }
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    location ~ /\.(ht|git) { deny all; }
    location ~* ^/system/(storage|config)/ { deny all; }
}
NGINX
ln -sf /etc/nginx/sites-available/opencart /etc/nginx/sites-enabled/opencart
nginx -t
service php8.3-fpm restart
service nginx restart
echo "OpenCart установлен: http://localhost:8059/"
