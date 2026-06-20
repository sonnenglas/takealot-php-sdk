<?php

/**
 * Example: list a single page of sales.
 *
 * Usage:
 *   TAKEALOT_API_KEY=xxx php examples/01-list-sales.php [order_date__gte] [order_date__lte]
 *
 *   Defaults to the first day of the current month through today.
 *     TAKEALOT_API_KEY=xxx php examples/01-list-sales.php 2026-06-01 2026-06-30
 *
 * What it shows:
 *   The simplest read: GET /sales for an inclusive order-date range (SAST),
 *   with include_count=true so we can print the total number of matches. Each
 *   item is a typed Sale DTO; selling_price is in whole South African Rand.
 *
 * Expected output:
 *   Sales on this page: 42
 *   Total matching:     42
 *   More pages?         no
 *
 *   Order 9876543 · GLAS-CLASSIC-250 · qty 2 · R345 · JHB
 *   ...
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
$to   = $argv[2] ?? date('Y-m-d');

$client = new Client(apiKey: $apiKey);

try {
    $page = $client->sales()->list([
        'order_date__gte' => $from,
        'order_date__lte' => $to,
        'limit'           => 100,
        'include_count'   => true,
    ]);
} catch (TakealotException $e) {
    fwrite(STDERR, "Takealot API call failed ({$e->getCode()}): {$e->getMessage()}\n");
    exit(1);
}

echo "Sales on this page: " . count($page->items) . "\n";
echo "Total matching:     " . ($page->count ?? 'n/a') . "\n";
echo "More pages?         " . ($page->hasMore() ? 'yes' : 'no') . "\n\n";

foreach ($page->items as $sale) {
    printf(
        "Order %d · %s · qty %d · R%d · %s\n",
        $sale->orderId,
        $sale->sku,
        $sale->quantity,
        $sale->sellingPrice,
        $sale->salesRegion ?? 'unknown',
    );
}

if ($page->hasMore()) {
    echo "\nThere are more pages. See 02-iterate-sales.php to walk them all.\n";
}
