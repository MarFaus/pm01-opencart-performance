<?php
/** Итог прогона: время разбора очереди, пропускная способность, распределение по воркерам. */
require __DIR__ . '/jobs.php';

$redis = redis_conn();
$db = db_conn();
$t0 = (float) $redis->get('bench:enqueued_at');
$s = $db->query('SELECT COUNT(*) n, MAX(finished_at) last, AVG(finished_at - started_at) avg_run, AVG(started_at - queued_at) avg_wait, MAX(started_at - queued_at) max_wait FROM oc_job_log')->fetch_assoc();
$drain = $s['last'] - $t0;
$out = [
    'jobs_done' => (int) $s['n'],
    'queue_left' => $redis->lLen(QUEUE),
    'failed' => $redis->lLen(FAILED),
    'drain_seconds' => round($drain, 2),
    'jobs_per_second' => round($s['n'] / $drain, 1),
    'avg_run_ms' => round($s['avg_run'] * 1000, 1),
    'avg_wait_s' => round($s['avg_wait'], 2),
    'max_wait_s' => round($s['max_wait'], 2),
    'per_worker' => array_column($db->query('SELECT worker, COUNT(*) n FROM oc_job_log GROUP BY worker ORDER BY worker')->fetch_all(MYSQLI_ASSOC), 'n', 'worker'),
];
echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
