#!/bin/bash
# Шаг 2 после wsl-install.sh (от root, из корня репозитория): bash scripts/wsl-setup.sh
#  1) каталог «СпортЛиния»: картинки и SQL (демо-товары OpenCart удаляются);
#  2) код очереди в /opt/oc-queue, файл окружения с доступом к БД (права 600);
#  3) стенд замера /bench/order.php в корне магазина;
#  4) команды oc-workers N и oc-bench (воркеры работают от www-data).
set -euo pipefail
REPO="$(cd "$(dirname "$0")/.." && pwd)"
DB_PASS_FILE="${DB_PASS_FILE:-$REPO/../db_pass.txt}"

mkdir -p /var/www/opencart/image/catalog/sport
cp "$REPO"/seed/images/*.jpg /var/www/opencart/image/catalog/sport/
mysql opencart < "$REPO/seed/sport.sql"
rm -rf /var/www/opencart/system/storage/cache/* /var/www/opencart/image/cache/catalog/sport

mkdir -p /opt/oc-queue /var/log/oc-queue
cp "$REPO"/queue/*.php /opt/oc-queue/
printf 'DB_HOST=localhost\nDB_NAME=opencart\nDB_USER=oc_user\nDB_PASSWORD=%s\nREDIS_HOST=127.0.0.1\nOC_ROOT=/var/www/opencart\n' "$(tr -d '\r\n' < "$DB_PASS_FILE")" > /opt/oc-queue/env
chown www-data:www-data /opt/oc-queue/env /var/log/oc-queue && chmod 600 /opt/oc-queue/env

mkdir -p /var/www/opencart/bench
sed 's#/opt/queue/jobs.php#/opt/oc-queue/jobs.php#' "$REPO/bench/order.php" > /var/www/opencart/bench/order.php
# переменные окружения для PHP-FPM (стенд замера читает их через getenv)
grep -q 'oc-queue' /etc/php/8.3/fpm/pool.d/www.conf || {
  echo '; oc-queue'; sed 's/^\(.*\)=\(.*\)$/env[\1] = \2/' /opt/oc-queue/env; } >> /etc/php/8.3/fpm/pool.d/www.conf
chown -R www-data:www-data /var/www/opencart/image /var/www/opencart/bench

cat > /usr/local/bin/oc-workers <<'SH'
#!/bin/bash
# oc-workers N — остановить текущих воркеров и запустить N новых (0 — только остановить)
pkill -TERM -f /opt/oc-queue/worker.php && sleep 3 || true
for i in $(seq 1 "${1:-1}"); do
  runuser -u www-data -- env $(cat /opt/oc-queue/env) nohup php /opt/oc-queue/worker.php >> /var/log/oc-queue/worker-$i.log 2>&1 &
done
sleep 1; echo "воркеров: $(pgrep -fc '^php /opt/oc-queue/worker.php' || true)"
SH
cat > /usr/local/bin/oc-bench <<'SH'
#!/bin/bash
# oc-bench enqueue N | report — постановка задач и итог прогона
runuser -u www-data -- env $(cat /opt/oc-queue/env) php "/opt/oc-queue/${1}.php" "${@:2}"
SH
chmod +x /usr/local/bin/oc-workers /usr/local/bin/oc-bench
service php8.3-fpm restart
echo "Готово: товаров $(mysql -N opencart -e 'select count(*) from oc_product'), стенд http://localhost:8059/bench/order.php"
