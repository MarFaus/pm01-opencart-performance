<?php
/**
 * Фоновые задачи магазина и подключение к Redis/MySQL.
 * Используется воркером (worker.php), постановщиком (enqueue.php) и стендом замеров (bench/order.php).
 */

const QUEUE = 'queue:jobs';
const FAILED = 'queue:failed';
const SIZES = [[500, 500], [228, 228], [100, 100], [47, 47]];

function redis_conn(): Redis
{
    $r = new Redis();
    $r->connect(getenv('REDIS_HOST') ?: 'redis', 6379, 2.0);
    return $r;
}

function db_conn(): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = new mysqli(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), getenv('DB_NAME'));
    $db->set_charset('utf8mb4');
    return $db;
}

function ensure_log_table(mysqli $db): void
{
    $db->query("CREATE TABLE IF NOT EXISTS oc_job_log (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        job_id VARCHAR(40) NOT NULL,
        type VARCHAR(30) NOT NULL,
        worker VARCHAR(64) NOT NULL,
        queued_at DOUBLE NOT NULL,
        started_at DOUBLE NOT NULL,
        finished_at DOUBLE NOT NULL,
        attempts TINYINT NOT NULL DEFAULT 1,
        result VARCHAR(255) NULL,
        KEY (job_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

/** Задача 1 (CPU): нарезать фото товара в размеры витрины средствами GD. */
function job_thumbnails(mysqli $db, array $job): string
{
    $row = $db->query('SELECT image FROM oc_product WHERE product_id = ' . (int) $job['product_id'])->fetch_assoc();
    $src = (getenv('OC_ROOT') ?: '/var/www/html') . '/image/' . ($row['image'] ?? '');
    if (!$row || !is_file($src)) {
        throw new RuntimeException('нет картинки товара ' . $job['product_id']);
    }
    $img = imagecreatefromjpeg($src);
    $dir = '/tmp/thumbs/' . $job['id'];
    @mkdir($dir, 0777, true);
    foreach (SIZES as [$w, $h]) {
        $dst = imagecreatetruecolor($w, $h);
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $w, $h, imagesx($img), imagesy($img));
        imagejpeg($dst, "$dir/{$w}x{$h}.jpg", 90);
        imagedestroy($dst);
    }
    imagedestroy($img);
    array_map('unlink', glob("$dir/*.jpg"));
    rmdir($dir);
    return count(SIZES) . ' размера';
}

/**
 * Задача 2 (I/O): письмо покупателю о заказе. Текст собирается из БД,
 * отправка по SMTP заменена паузой 150 мс (средняя задержка почтового сервера).
 */
function job_order_email(mysqli $db, array $job): string
{
    $p = $db->query('SELECT pd.name, p.price FROM oc_product p JOIN oc_product_description pd USING (product_id)
                     WHERE p.product_id = ' . (int) $job['product_id'] . ' LIMIT 1')->fetch_assoc();
    $html = sprintf('<h1>Спасибо за заказ!</h1><p>%s — %s ₸</p>', htmlspecialchars($p['name'] ?? '?'), number_format((float) ($p['price'] ?? 0), 0, '.', ' '));
    usleep(150_000);
    return 'письмо ' . strlen($html) . ' байт';
}

function run_job(mysqli $db, array $job): string
{
    return match ($job['type']) {
        'thumbnails' => job_thumbnails($db, $job),
        'order_email' => job_order_email($db, $job),
        default => throw new InvalidArgumentException('неизвестный тип ' . $job['type']),
    };
}

/** «Заказ оформлен»: две фоновые задачи на один заказ. */
function order_jobs(int $productId): array
{
    $now = microtime(true);
    return [
        ['id' => bin2hex(random_bytes(8)), 'type' => 'order_email', 'product_id' => $productId, 'queued_at' => $now, 'attempts' => 0],
        ['id' => bin2hex(random_bytes(8)), 'type' => 'thumbnails', 'product_id' => $productId, 'queued_at' => $now, 'attempts' => 0],
    ];
}
