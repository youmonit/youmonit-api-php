<?php
declare(strict_types=1);

// Print every monitor with its current state.
//   php examples-list-monitors.php            all monitors
//   php examples-list-monitors.php offline    only those that are down

/** @var YouMonit $ym */
$ym = require __DIR__ . '/_bootstrap.php';

$filter = isset($argv[1]) ? ['status' => $argv[1]] : [];

try {
    $account = $ym->me();
    echo "Workspace: {$account['name']}\n\n";

    printf("%-6s %-9s %-8s %8s  %s\n", 'ID', 'STATE', 'TYPE', 'MS', 'NAME');
    $n = 0;
    foreach ($ym->allMonitors($filter) as $m) {
        printf(
            "%-6d %-9s %-8s %8s  %s%s\n",
            $m['id'],
            $m['last_status'],
            $m['type'],
            $m['last_response_ms'] ?? '-',
            $m['name'],
            $m['is_paused'] ? '  (paused)' : ''
        );
        $n++;
    }
    echo "\n$n monitor(s)\n";
} catch (YouMonitException $e) {
    fwrite(STDERR, "YouMonit API error {$e->getCode()}: {$e->getMessage()}\n");
    exit(1);
}
