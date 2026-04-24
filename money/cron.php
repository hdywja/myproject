<?php
// This script can be used as a cPanel cron job path.
// Example cPanel cron command:
// /usr/bin/php /home/youruser/public_html/money/cron.php
// or use wget/curl to call the URL:
// wget -qO- https://yourdomain.com/money/cron.php

$stateFile = __DIR__ . '/cron_state.json';
$now = time();
$periodSeconds = 120;
$nextRun = $now + $periodSeconds;

$state = [
    'last_run' => $now,
    'next_run' => $nextRun,
    'updated_at' => date('c', $now),
    'period_seconds' => $periodSeconds,
];

file_put_contents($stateFile, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

if (isset($_GET['status'])) {
    header('Content-Type: application/json');
    echo json_encode($state);
    exit;
}

header('Content-Type: text/plain; charset=utf-8');
echo "OK\n";
echo "Last run: " . date('Y-m-d H:i:s', $now) . "\n";
echo "Next run: " . date('Y-m-d H:i:s', $nextRun) . "\n";
