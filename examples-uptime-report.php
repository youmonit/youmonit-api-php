<?php
declare(strict_types=1);

// Uptime of every monitor over a period, plus the outages going on now.
//   php examples-uptime-report.php        last 7 days
//   php examples-uptime-report.php 30d    24h, 7d, 30d or 90d
//
// Run it from cron and mail the output, or feed it into your own dashboard.

/** @var YouMonit $ym */
$ym = require __DIR__ . '/_bootstrap.php';

$period = $argv[1] ?? '7d';

try {
    echo "Uptime, last $period\n\n";
    printf("%-36s %9s %9s %8s\n", 'MONITOR', 'UPTIME', 'AVG MS', 'CHECKS');
    foreach ($ym->allMonitors() as $m) {
        $u = $ym->uptime($m['id'], $period);
        printf(
            "%-36s %8.2f%% %9s %8d\n",
            mb_strimwidth($m['name'], 0, 36, '…'),
            $u['uptime_pct'],
            $u['avg_ms'] ?? '-',
            $u['count']
        );
    }

    $open = $ym->incidents(['status' => 'open'])['incidents'];
    echo "\nOpen incidents: " . count($open) . "\n";
    foreach ($open as $i) {
        echo "  #{$i['id']}  {$i['monitor_name']}  since {$i['started_at']}\n";
    }
} catch (YouMonitException $e) {
    fwrite(STDERR, "YouMonit API error {$e->getCode()}: {$e->getMessage()}\n");
    exit(1);
}
