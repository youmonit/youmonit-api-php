<?php
declare(strict_types=1);

// Shared start of every example: load the client and read the API key
// from the environment, so the key never ends up in a file you commit.
require __DIR__ . '/YouMonit.php';

$key = getenv('YOUMONIT_API_KEY') ?: '';
if ($key === '') {
    fwrite(STDERR, "Set your API key first:\n  export YOUMONIT_API_KEY=ymk_live_...\n");
    exit(1);
}
return new YouMonit($key);
