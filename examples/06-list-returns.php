<?php

/**
 * Example: list recent customer returns.
 *
 * Usage:
 *   TAKEALOT_API_KEY=xxx php examples/06-list-returns.php [return_date__gte]
 *
 *   Defaults to the last 30 days.
 *     TAKEALOT_API_KEY=xxx php examples/06-list-returns.php 2026-06-01
 *
 * What it shows:
 *   GET /returns lists products customers returned. We expand `outcomes` so we
 *   can show where each returned unit ended up (e.g. back to sellable stock, or
 *   routed to a removal order), and use include_count to print the total.
 *   return_reason and the outcome status are typed enums.
 *
 * Expected output:
 *   Returns since 2026-06-01 (total: 17):
 *
 *   RRN-QBYQ7-E67K  GLAS-CLASSIC-250  x1  defective_or_damaged   -> sellable_stock
 *   RRN-ABCDE-12FG  GLAS-MINI-100     x2  changed_my_mind        -> removal_order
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

$from = $argv[1] ?? date('Y-m-d', strtotime('-30 days'));

$client = new Client(apiKey: $apiKey);

try {
    // First page also carries the total count.
    $page = $client->returns()->list([
        'return_date__gte' => $from,
        'expands'          => ['outcomes'],
        'limit'            => 100,
        'include_count'    => true,
    ]);
} catch (TakealotException $e) {
    fwrite(STDERR, "Takealot API call failed ({$e->getCode()}): {$e->getMessage()}\n");
    exit(1);
}

echo "Returns since {$from} (total: " . ($page->count ?? 'n/a') . "):\n\n";

foreach ($page->items as $return) {
    // outcomes[] is present because we expanded it; status is a nullable enum,
    // and returnReasonRaw preserves the raw string even for unmapped reasons.
    $outcome = $return->outcomes[0]->status?->value ?? 'pending';
    $reason  = $return->returnReason?->value ?? $return->returnReasonRaw ?? 'unknown';

    printf(
        "%-15s %-18s x%d  %-22s -> %s\n",
        $return->returnReferenceNumber ?? '(no rrn)',
        $return->sku ?? '(no sku)',
        $return->quantity ?? 0,
        $reason,
        $outcome,
    );
}

if ($page->hasMore()) {
    echo "\nMore pages available — use returns()->iterate() to walk them all.\n";
}
