<?php
/**
 * Стенд замера «оформление заказа».
 *   ?mode=sync  — задачи заказа (письмо + картинки) выполняются прямо в запросе покупателя;
 *   ?mode=async — задачи ставятся в очередь Redis, покупатель сразу получает ответ.
 */
require '/opt/queue/jobs.php';

$mode = ($_GET['mode'] ?? 'async') === 'sync' ? 'sync' : 'async';
$db = db_conn();
$productId = (int) $db->query('SELECT product_id FROM oc_product WHERE status = 1 ORDER BY RAND() LIMIT 1')->fetch_row()[0];
$jobs = order_jobs($productId);

if ($mode === 'sync') {
    foreach ($jobs as $job) {
        run_job($db, $job);
    }
} else {
    $redis = redis_conn();
    foreach ($jobs as $job) {
        $redis->lPush(QUEUE, json_encode($job));
    }
}

header('Content-Type: application/json; charset=utf-8');
http_response_code($mode === 'sync' ? 200 : 202);
echo json_encode(['mode' => $mode, 'product_id' => $productId, 'jobs' => count($jobs)]);
