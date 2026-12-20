# Производительность обработки задач: OpenCart «СпортЛиния» (ПМ01, Moodle 21460)

Репозиторий: https://github.com/MarFaus/pm01-opencart-performance
Продолжение (ПР59, несколько воркеров): папка `../59-opencart-queue-workers`, репозиторий pm01-59-opencart-queue-workers.

## Запуск
- Стенд в WSL Ubuntu-22.04 (root): nginx + PHP 8.3 FPM + MySQL 8 + Redis 6, OpenCart в `/var/www/opencart`, порт 8059 (80/8080/8052 заняты другими проектами).
- Из Git Bash: `MSYS_NO_PATHCONV=1 wsl.exe -d Ubuntu-22.04 -u root -- bash -c "..."`.
- `scripts/wsl-install.sh` (установка), затем `DB_PASS_FILE=<файл> bash scripts/wsl-setup.sh` (каталог, KZT, очередь в /opt/oc-queue, /bench/order.php, команды oc-workers/oc-bench).
- `oc-workers N` (0 — стоп), `oc-bench enqueue N|report`.
- k6 портативный: `k6 run -e VUS=10 tests/load/storefront.js`, `-e MODE=sync|async -e RATE=10 tests/load/order.js`.
- Отчёт: `docs/report/report.md` → docx скриптом md2docx (python-docx), титул: Глущенко, Мартыненко, Сулейменов.

## Решения
- WSL вместо Docker: docker-compose написан, но замеры сделаны в WSL.
- Отправка письма имитируется `usleep(150000)` — в отчёте сказано честно.
- Пароли admin/БД лежат вне репозитория (scratchpad), в `/opt/oc-queue/env` с правами 600. `.env` не читать.

## Подводные камни
- Установка и настройка от root в WSL требуют прямого разрешения пользователя (auto mode блокирует, пересылка от пульта не считается).
- `pgrep -fc worker.php` считает и обёртки runuser — считать по `^php /opt/oc-queue/worker.php`.
- PHP-FPM `pm.max_children=5` — потолок витрины (~29 rps).
- k6 async без RATE заливает очередь (129 тыс. задач) — перед серией чистить `redis-cli del queue:jobs`.

## Не сделано
- Заголовок главной остался «Your Store» (meta title магазина не поменялся).
