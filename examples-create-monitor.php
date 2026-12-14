<?php
declare(strict_types=1);

// Create a website monitor, then show how to pause it and delete it.
//   php examples-create-monitor.php https://shop.example.com "Storefront"
//
// The key needs the scope write:monitors.

/** @var YouMonit $ym */
$ym = require __DIR__ . '/_bootstrap.php';

$url  = $argv[1] ?? null;
$name = $argv[2] ?? null;
if (!$url) {
    fwrite(STDERR, "Usage: php examples-create-monitor.php <url> [name]\n");
    exit(1);
}

try {
    $monitor = $ym->createMonitor([
        'type'             => 'web',                  // a website check over HTTP/HTTPS
        'name'             => $name ?? parse_url($url, PHP_URL_HOST),
        'target'           => $url,
        'interval_seconds' => 300,                    // not below the minimum of your plan
    ]);
    echo "Created monitor #{$monitor['id']} \"{$monitor['name']}\"\n";
    echo "Open it: https://www.youmonit.com/app/monitors/{$monitor['id']}\n";

    // Later, for a planned maintenance:
    //   $ym->pauseMonitor($monitor['id']);
    //   $ym->resumeMonitor($monitor['id']);
    // And to remove it for good:
    //   $ym->deleteMonitor($monitor['id']);
} catch (YouMonitException $e) {
    // 422 means invalid input or a limit of the plan (number of monitors,
    // shortest interval, monitor type). The message says which.
    fwrite(STDERR, "YouMonit API error {$e->getCode()}: {$e->getMessage()}\n");
    exit(1);
}
