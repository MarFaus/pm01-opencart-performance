<?php
/**
 * Ставит в очередь задачи для N заказов: php /opt/queue/enqueue.php 100
 * Перед постановкой очищает журнал, чтобы замер был чистым.
 */
require __DIR__ . '/jobs.php';

$orders = (int) ($argv[1] ?? 100);
$redis = redis_conn();
$db = db_conn();
ensure_log_table($db);
$db->query('TRUNCATE oc_job_log');
$redis->del(QUEUE, FAILED, 'stats:done');

$ids = array_column($db->query('SELECT product_id FROM oc_product WHERE status = 1')->fetch_all(MYSQLI_ASSOC), 'product_id');
$start = microtime(true);
$pipe = $redis->multi(Redis::PIPELINE);
for ($i = 0; $i < $orders; $i++) {
    foreach (order_jobs((int) $ids[$i % count($ids)]) as $job) {
        $pipe->lPush(QUEUE, json_encode($job));
    }
}
$pipe->exec();
$redis->set('bench:enqueued_at', (string) $start);
printf("В очередь поставлено задач: %d (заказов: %d)\n", $orders * 2, $orders);
