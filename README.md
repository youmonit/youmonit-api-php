# YouMonit API: PHP examples

Working PHP examples for the API of [YouMonit](https://www.youmonit.com), a service that watches your websites, APIs, servers and AI agents and alerts you when something breaks.

The client is one file with no dependencies beyond the `curl` extension. Copy `YouMonit.php` into your project, or read it as a reference for writing your own.

## What is here

| File | What it does |
| --- | --- |
| `YouMonit.php` | The client: monitors, checks, uptime, incidents. |
| `examples-list-monitors.php` | Prints every monitor with its current state. |
| `examples-create-monitor.php` | Creates a website monitor. |
| `examples-uptime-report.php` | Uptime of every monitor over a period, plus open incidents. |

## Before you start

1. Sign in to [YouMonit](https://www.youmonit.com) (the free plan is enough to try the API with website monitors).
2. In the app open **Integrations & API** and create an API key. It starts with `ymk_live_` and is shown once.
3. Give the key only the scopes you need:

| Scope | Needed for |
| --- | --- |
| `read:monitors` | Listing monitors, checks and uptime |
| `write:monitors` | Creating, changing, pausing and deleting monitors |
| `read:incidents` | Listing incidents |
| `write:incidents` | Acknowledging incidents |
| `read:members` | `me()`, the workspace the key belongs to |

You need PHP 8.1 or newer with the `curl` extension.

## Run the examples

```bash
export YOUMONIT_API_KEY=ymk_live_your_key

php examples-list-monitors.php            # all monitors
php examples-list-monitors.php offline    # only those that are down
php examples-create-monitor.php https://shop.example.com "Storefront"
php examples-uptime-report.php 30d
```

## Use the client in your code

```php
require 'YouMonit.php';

$ym = new YouMonit(getenv('YOUMONIT_API_KEY'));

// What is down right now?
foreach ($ym->allMonitors(['status' => 'offline']) as $monitor) {
    echo $monitor['name'], ' is down', PHP_EOL;
}

// Pause a monitor during a deployment, resume it afterwards.
$ym->pauseMonitor(123);
// ... deploy ...
$ym->resumeMonitor(123);

// Uptime over the last 30 days.
$uptime = $ym->uptime(123, '30d');
echo $uptime['uptime_pct'], ' %', PHP_EOL;
```

## Errors

A failed call throws `YouMonitException`. Its code is the HTTP status and its message is the text the API returned.

| Status | Meaning |
| --- | --- |
| 401 | The key is missing, wrong or revoked. |
| 403 | The key lacks the scope the call needs. The message names the scope. |
| 404 | No such monitor or incident in this workspace. |
| 422 | Invalid input, or a limit of your plan was reached. |

## Good to know

- Lists are paged, at most 100 items per page. `allMonitors()` walks the pages for you.
- Which monitor types and how short an interval you can use depends on your [plan](https://www.youmonit.com/pricing).
- Keep the key out of your repository. The examples read it from the environment.

## Links

- [YouMonit](https://www.youmonit.com)
- [API reference](https://www.youmonit.com/docs) and the [OpenAPI file](https://www.youmonit.com/openapi.json)
- [Python examples](https://github.com/youmonit/youmonit-api-python)
- [Webhook receiver in PHP](https://github.com/youmonit/youmonit-webhook-php)
- [MCP examples](https://github.com/youmonit/youmonit-mcp-example)
- Questions: support@youmonit.com

## License

MIT
