<?php

/**
 * Example: iterate every sale across pages.
 *
 * Usage:
 *   TAKEALOT_API_KEY=xxx php examples/02-iterate-sales.php [order_date__gte]
 *
 *   Defaults to the first day of the current month.
 *     TAKEALOT_API_KEY=xxx php examples/02-iterate-sales.php 2026-06-01
 *
 * What it shows:
 *   Sales::iterate() — a lazy generator that transparently follows the
 *   continuation_token across every page, so you never manage paging by hand.
 *   Here we aggregate total units sold per SKU without ever holding more than
 *   one page in memory. A larger `limit` means fewer round-trips.
 *
 * Expected output:
 *   Walking sales since 2026-06-01 ...
 *
 *   Units sold per SKU (top 10):
 *     GLAS-CLASSIC-250   312
 *     GLAS-MINI-100      188
 *     ...
 *   Total sales lines: 540
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Sonnenglas\Takealot\Client;
use Sonnenglas\Takealot\Exceptions\TakealotException;

$apiKey = getenv('TAKEALOT_API_KEY');

if (! is_string($apiKey) || $apiKey === '') {
    fwrite(STDERR, "TAKEALOT_API_KEY is not set. Export your seller API key first:\n");
    fwrite(STDERR, "  export TAKEALOT_API_KEY=your_seller_api_key_here\n");
    exit(1);
}

$from = $argv[1] ?? date('Y-m-01');

$client = new Client(apiKey: $apiKey);

echo "Walking sales since {$from} ...\n\n";

$unitsBySku = [];
$lineCount  = 0;

try {
    foreach ($client->sales()->iterate(['order_date__gte' => $from, 'limit' => 100]) as $sale) {
        $unitsBySku[$sale->sku] = ($unitsBySku[$sale->sku] ?? 0) + $sale->quantity;
        $lineCount++;
    }
} catch (TakealotException $e) {
    fwrite(STDERR, "Takealot API call failed ({$e->getCode()}): {$e->getMessage()}\n");
    exit(1);
}

arsort($unitsBySku);

echo "Units sold per SKU (top 10):\n";
foreach (array_slice($unitsBySku, 0, 10, true) as $sku => $units) {
    printf("  %-20s %d\n", $sku, $units);
}

echo "\nTotal sales lines: {$lineCount}\n";
