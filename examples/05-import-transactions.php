<?php

/**
 * Example: import the transaction ledger and total by category.
 *
 * Usage:
 *   TAKEALOT_API_KEY=xxx php examples/05-import-transactions.php [created_at__gte] [created_at__lte]
 *
 *   Defaults to the last 30 days. Dates are ISO-8601 (date-time) in SAST.
 *     TAKEALOT_API_KEY=xxx php examples/05-import-transactions.php \
 *       "2026-06-01T00:00:00+02:00" "2026-06-30T23:59:59+02:00"
 *
 * What it shows:
 *   GET /transactions is your financial ledger, returned most-recent first.
 *   This script iterates every transaction in a date window and sums the
 *   amount (incl. VAT) by category using the TransactionType enum's category()
 *   helper (charge / payment / reversal / disbursement / funding-repayment).
 *
 *   NOTE: the API caps the date range at 180 days per query (default: last 30).
 *   For a longer back-fill, call this once per 180-day window.
 *
 * Expected output:
 *   Importing transactions 2026-05-21T... -> 2026-06-20T... (SAST)
 *
 *   Totals by category (incl. VAT):
 *     payment            R  48210.00
 *     charge             R -12655.75
 *     reversal           R    980.00
 *     disbursement       R -35000.00
 *   Transactions processed: 1,204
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

$from = $argv[1] ?? date('c', strtotime('-30 days'));
$to   = $argv[2] ?? date('c');

$client = new Client(apiKey: $apiKey);

echo "Importing transactions {$from} -> {$to} (SAST)\n\n";

$totals    = [];
$processed = 0;

try {
    $transactions = $client->transactions()->iterate([
        'created_at__gte' => $from,
        'created_at__lte' => $to,
        'limit'           => 100,
    ]);

    foreach ($transactions as $tx) {
        // transactionType is null only if the API sends a value the enum does
        // not yet cover; fall back to 'uncategorised' so nothing is dropped.
        $category = $tx->transactionType?->category() ?? 'uncategorised';
        $totals[$category] = ($totals[$category] ?? 0.0) + ($tx->amountInclVat ?? 0.0);
        $processed++;
    }
} catch (TakealotException $e) {
    fwrite(STDERR, "Takealot API call failed ({$e->getCode()}): {$e->getMessage()}\n");
    exit(1);
}

echo "Totals by category (incl. VAT):\n";
foreach ($totals as $category => $amount) {
    printf("  %-18s R %10.2f\n", $category, $amount);
}

echo "Transactions processed: " . number_format($processed) . "\n";
