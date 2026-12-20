#!/bin/sh
# Конфиги OpenCart создаёт установщик; храним их в томе, чтобы пересборка образа их не теряла.
if [ -f /var/www/config/config.php ]; then
  cp /var/www/config/config.php /var/www/html/config.php
  cp /var/www/config/admin-config.php /var/www/html/admin/config.php
  rm -rf /var/www/html/install
fi
exec "$@"
