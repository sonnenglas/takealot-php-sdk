# Quickstart

Pull your first Takealot sales in five minutes. This guide assumes you have
already followed the [installation guide](installation.md) and have a Takealot
Seller **API key** on hand — generate one in the
[Seller Portal](https://seller.takealot.com/) under **Settings → API Access**.

## Why

The Takealot Marketplace API is a straightforward read API: authenticate with
an `X-API-Key` header, `GET` a collection or a single resource, and page through
large result sets with a `continuation_token`. This SDK gives you typed
responses and handles paging and rate-limit retries for you.

## How

### Step 1. Set your API key

Export it once in your shell so you do not paste it into source code:

```bash
export TAKEALOT_API_KEY=your_seller_api_key_here
```

### Step 2. Write the script

Create `sales.php`:

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use Sonnenglas\Takealot\Client;
use Sonnenglas\Takealot\Exceptions\TakealotException;

// 1. Construct the client. The API key is the only required argument;
//    the HTTP client and PSR-17 request factory are auto-discovered.
$client = new Client(apiKey: getenv('TAKEALOT_API_KEY'));

// 2. List a page of sales. order_date filters are inclusive YYYY-MM-DD
//    dates in SAST; limit is 1–100 (default 20).
try {
    $page = $client->sales()->list([
        'order_date__gte' => '2026-06-01',
        'order_date__lte' => '2026-06-30',
        'limit'           => 100,
        'include_count'   => true,
    ]);
} catch (TakealotException $e) {
    fwrite(STDERR, "Takealot API call failed: {$e->getMessage()}\n");
    exit(1);
}

// 3. Inspect the page.
echo "Sales on this page: " . count($page->items) . "\n";
echo "Total matching:     " . ($page->count ?? 'n/a') . "\n";
echo "More pages?         " . ($page->hasMore() ? 'yes' : 'no') . "\n\n";

// 4. Walk the rows. Each item is a typed Sale DTO.
foreach ($page->items as $sale) {
    printf(
        "Order %d · item %d · %s · qty %d · R%d · %s\n",
        $sale->orderId,
        $sale->orderItemId,
        $sale->sku,
        $sale->quantity,
        $sale->sellingPrice,            // whole South African Rand
        $sale->salesRegion ?? 'unknown',
    );
}
```

### Step 3. Run it

```bash
php sales.php
```

Expected output (your data will differ):

```
Sales on this page: 42
Total matching:     42
More pages?         no

Order 9876543 · item 12345678 · GLAS-CLASSIC-250 · qty 2 · R345 · JHB
Order 9876544 · item 12345681 · GLAS-MINI-100 · qty 1 · R199 · CPT
...
```

## A note on amounts

`Sale::$sellingPrice` is an integer amount in **whole South African Rand** — the
Marketplace API returns prices as whole rand for sales and offers. The fee
fields (`$successFee`, `$fulfillmentFee`, `$totalFees`, …) are decimal `float`
amounts and are nullable, because the API may omit them on some sale statuses.

## Step 4. Iterate every sale, not just one page

For anything beyond a single page, use `iterate()`. It transparently follows
the `continuation_token` until there are no more pages, yielding one `Sale` at a
time so you never hold the whole result set in memory:

```php
$unitsBySku = [];

foreach ($client->sales()->iterate(['order_date__gte' => '2026-06-01']) as $sale) {
    $unitsBySku[$sale->sku] = ($unitsBySku[$sale->sku] ?? 0) + $sale->quantity;
}

arsort($unitsBySku);

foreach (array_slice($unitsBySku, 0, 5, true) as $sku => $units) {
    echo "{$sku}: {$units} units\n";
}
```

See the [pagination guide](pagination.md) for the difference between `list()`
and `iterate()` and when to use each.

## Step 5. Read your settlement balance

The balances endpoint returns a single object, not a collection — so its
accessor exposes `get()`, not `list()`. The figures live on a nested,
nullable `balances` breakdown:

```php
$balances = $client->balances()->get()->balances;

printf("Current:   R%.2f\n", $balances?->current ?? 0.0);
printf("Available: R%.2f\n", $balances?->available ?? 0.0);
printf("Held back: R%.2f\n", $balances?->heldBack ?? 0.0);
```

The same single-object pattern applies to `$client->seller()->get()` (your
account info) and `$client->facilities()->enabledRegions()`.

## Common pitfalls

- **`limit` is capped per endpoint.** Sales and transactions allow `1–100`
  (default `20`); offers and shipments allow `1–1000` (default `100`); returns
  allow `1–100` (default `10`). Asking for more returns a `ValidationException`.
- **A continuation token ignores all other parameters.** When you page
  manually, send the token by itself — the API discards any filters or `limit`
  passed alongside it. `iterate()` handles this for you.
- **No count when paging.** The `count` field is only present when you request
  `include_count=true` **and** you are not sending a continuation token.
- **Dates are SAST.** `order_date__gte` / `order_date__lte` are interpreted in
  South African Standard Time (UTC+2).

## Next steps

- [Pagination](pagination.md) — walk large result sets efficiently.
- [Error handling](error-handling.md) — what to do when the API returns 4xx/5xx.
- [Rate limiting & retries](rate-limiting.md) — how the SDK handles 429.
- [Examples](../../examples/) — runnable scripts for the full set of resources.
