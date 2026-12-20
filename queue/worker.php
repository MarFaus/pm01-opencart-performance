<?php
/**
 * Воркер очереди: забирает задачи из списка Redis командой BRPOP и выполняет их.
 * Несколько воркеров запускаются как реплики сервиса worker (docker compose --scale worker=N).
 * BRPOP атомарный: одну задачу получает ровно один воркер.
 */
require __DIR__ . '/jobs.php';

$name = gethostname() . ':' . getmypid();
$stop = false;
pcntl_async_signals(true);
pcntl_signal(SIGTERM, function () use (&$stop) { $stop = true; });
pcntl_signal(SIGINT, function () use (&$stop) { $stop = true; });

$redis = redis_conn();
$db = db_conn();
ensure_log_table($db);
fwrite(STDOUT, "[$name] воркер запущен\n");

while (!$stop) {
    $item = $redis->brPop([QUEUE], 2);
    if (!$item) {
        continue;
    }
    $job = json_decode($item[1], true);
    $job['attempts']++;
    $started = microtime(true);
    try {
        $result = run_job($db, $job);
        $finished = microtime(true);
        $stmt = $db->prepare('INSERT INTO oc_job_log (job_id, type, worker, queued_at, started_at, finished_at, attempts, result) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('sssdddis', $job['id'], $job['type'], $name, $job['queued_at'], $started, $finished, $job['attempts'], $result);
        $stmt->execute();
        $redis->incr('stats:done');
        fwrite(STDOUT, sprintf("[%s] %s %s %.0f мс: %s\n", $name, $job['type'], $job['id'], ($finished - $started) * 1000, $result));
    } catch (Throwable $e) {
        // до трёх попыток, потом в список неудачных задач
        $job['error'] = $e->getMessage();
        $job['attempts'] < 3 ? $redis->lPush(QUEUE, json_encode($job)) : $redis->lPush(FAILED, json_encode($job));
        fwrite(STDERR, "[$name] ошибка {$job['id']}: {$e->getMessage()}\n");
    }
}
fwrite(STDOUT, "[$name] остановлен по сигналу, текущая задача завершена\n");
