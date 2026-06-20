<?php

/**
 * Example: fetch your settlement balance.
 *
 * Usage:
 *   TAKEALOT_API_KEY=xxx php examples/03-fetch-balances.php
 *
 * What it shows:
 *   GET /balances returns a single object (not a collection), so the resource
 *   accessor exposes get() rather than list(). The result is a
 *   DisbursementInformation whose figures live on a nested, nullable `balances`
 *   breakdown in South African Rand: the current total balance, the amount
 *   available for payout, and the amount held back.
 *
 * Expected output:
 *   Takealot account balance
 *   ------------------------
 *   Current:   R 15000.50
 *   Available: R 12500.00
 *   Held back: R  2500.50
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

$client = new Client(apiKey: $apiKey);

try {
    $balances = $client->balances()->get()->balances;
} catch (TakealotException $e) {
    fwrite(STDERR, "Takealot API call failed ({$e->getCode()}): {$e->getMessage()}\n");
    exit(1);
}

echo "Takealot account balance\n";
echo "------------------------\n";
printf("Current:   R %9.2f\n", $balances?->current ?? 0.0);
printf("Available: R %9.2f\n", $balances?->available ?? 0.0);
printf("Held back: R %9.2f\n", $balances?->heldBack ?? 0.0);
