<?php

/**
 * Example: flag low Takealot warehouse stock from your offers.
 *
 * Usage:
 *   TAKEALOT_API_KEY=xxx php examples/04-low-stock-from-offers.php [threshold]
 *
 *   threshold defaults to 10 units.
 *     TAKEALOT_API_KEY=xxx php examples/04-low-stock-from-offers.php 5
 *
 * What it shows:
 *   Offer responses do NOT include stock by default — you request it with the
 *   `expands` parameter. Here we expand `takealot_warehouse_stock` (and select
 *   a few fields to keep responses small), iterate every buyable offer, and
 *   print any region where the available quantity is at or below the threshold.
 *   Regions are CPT / JHB / DBN.
 *
 * Expected output:
 *   Low stock (<= 10 units) in Takealot warehouses:
 *
 *   GLAS-MINI-100        JHB   3 available   (sold 80 in 30d)
 *   GLAS-CLASSIC-250     CPT   7 available   (sold 142 in 30d)
 *   ...
 *   Checked 218 buyable offers.
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Sonnenglas\Takealot\Client;
use Sonnenglas\Takealot\Enums\OfferStatus;
use Sonnenglas\Takealot\Exceptions\TakealotException;

$apiKey = getenv('TAKEALOT_API_KEY');

if (! is_string($apiKey) || $apiKey === '') {
    fwrite(STDERR, "TAKEALOT_API_KEY is not set. Export your seller API key first:\n");
    fwrite(STDERR, "  export TAKEALOT_API_KEY=your_seller_api_key_here\n");
    exit(1);
}

$threshold = isset($argv[1]) && ctype_digit((string) $argv[1]) ? (int) $argv[1] : 10;

$client = new Client(apiKey: $apiKey);

echo "Low stock (<= {$threshold} units) in Takealot warehouses:\n\n";

$checked = 0;

try {
    $offers = $client->offers()->iterate([
        'status'  => OfferStatus::Buyable->value,
        'expands' => ['takealot_warehouse_stock'],
        'fields'  => ['offer_id', 'sku', 'title'],
        'limit'   => 500,
    ]);

    foreach ($offers as $offer) {
        $checked++;

        foreach ($offer->takealotWarehouseStock as $regionStock) {
            $available = $regionStock->quantityAvailable ?? 0;

            if ($available <= $threshold) {
                printf(
                    "%-20s %-4s %3d available   (sold %d in 30d)\n",
                    $offer->sku ?? '(no sku)',
                    $regionStock->region?->value ?? '?',
                    $available,
                    $regionStock->quantitySold30Days ?? 0,
                );
            }
        }
    }
} catch (TakealotException $e) {
    fwrite(STDERR, "Takealot API call failed ({$e->getCode()}): {$e->getMessage()}\n");
    exit(1);
}

echo "\nChecked {$checked} buyable offers.\n";
