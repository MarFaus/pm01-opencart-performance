# Производительность обработки задач: магазин «СпортЛиния» на OpenCart

Практическая работа по ПМ01. На OpenCart 4.1.0.4 запущен магазин спортивной одежды. Замерено время ответа витрины под нагрузкой и то, как фоновая очередь Redis ускоряет оформление заказа.

Отчёт: [docs/report/Отчет_Производительность_обработки_задач.docx](docs/report/Отчет_Производительность_обработки_задач.docx), исходник в [docs/report/report.md](docs/report/report.md).

![Главная страница](docs/screenshots/01-home.png)

## Что внутри

- `seed/`: каталог (4 категории, 16 товаров с ценами в тенге), картинки и генератор `sport.sql`.
- `queue/`: задачи заказа (`jobs.php`), воркер на `BRPOP` (`worker.php`), постановка задач и отчёт по прогону.
- `bench/order.php`: стенд «оформление заказа» с режимами `sync` и `async`.
- `tests/load/`: сценарии k6 для витрины и заказа.
- `docs/results/`: сырые результаты прогонов (вывод k6 и JSON).
- `scripts/`: установка в WSL Ubuntu (`wsl-install.sh`, `wsl-setup.sh`) и вариант для Docker.

## Запуск (WSL Ubuntu 22.04)

Нужны nginx, PHP 8.3 FPM, MySQL 8 и Redis. Пароль администратора и пароль БД лежат в отдельных файлах вне репозитория, в скрипты они не вписаны.

```bash
sudo bash scripts/wsl-install.sh        # OpenCart в /var/www/opencart, сайт на :8059
sudo DB_PASS_FILE=/путь/к/db_pass.txt bash scripts/wsl-setup.sh   # каталог, валюта, очередь, стенд
sudo oc-workers 4                        # запустить 4 воркера
```

Магазин открывается на http://localhost:8059/.

Есть и `docker-compose.yml` (mysql, redis, shop, worker). Скопируйте `.env.example` в `.env`, впишите пароли и запустите `docker compose up -d --build`. Замеры в отчёте сделаны на варианте с WSL.

## Замеры

```bash
k6 run -e VUS=10 tests/load/storefront.js
k6 run -e MODE=sync  -e RATE=10 tests/load/order.js
k6 run -e MODE=async -e RATE=10 tests/load/order.js
```

| Оформление заказа, 10 заказов/с | Среднее | p95 |
|---|---|---|
| Задачи в запросе (sync) | 188,7 мс | 191,4 мс |
| Задачи в очереди Redis (async) | 2,27 мс | 3,34 мс |

Витрина без ошибок выдержала 25 одновременных пользователей. Пик пропускной способности, 29 запросов/с, был при 10 пользователях: упирается в 5 процессов PHP-FPM. Один воркер разбирает около 10 задач в секунду. Отправка письма на стенде имитируется задержкой 150 мс, настоящего SMTP нет.

Продолжение с несколькими воркерами: [pm01-59-opencart-queue-workers](https://github.com/MarFaus/pm01-59-opencart-queue-workers).

Авторы: Глущенко, Мартыненко, Сулейменов.
