# Examples

Runnable PHP scripts that exercise the read operations the SDK exposes. Every
example here is intentionally framework-free — copy them into your own project
as-is, or use them as a fixture for ad-hoc debugging.

## Prerequisites

- The SDK installed in your project: `composer require sonnenglas/takealot-php-sdk`.
- A PSR-18 HTTP client; the easiest is Guzzle: `composer require guzzlehttp/guzzle`.
- A Takealot Seller **API key** exported as `TAKEALOT_API_KEY`. Generate one in
  the [Seller Portal](https://seller.takealot.com/) under **Settings → API
  Access**.

```bash
export TAKEALOT_API_KEY=your_seller_api_key_here
```

Never paste a key directly into a script or commit it — export it as an
environment variable. Each script begins with a defensive check and exits with a
friendly message if `TAKEALOT_API_KEY` is missing.

## Running an example

The scripts assume they live alongside the SDK's `vendor/` directory. Adjust the
`require __DIR__ . '/../vendor/autoload.php'` path if you have copied them into a
different project layout.

```bash
export TAKEALOT_API_KEY=your_seller_api_key_here
php examples/01-list-sales.php
```

## What's in here

| Script | What it does |
|--------|--------------|
| [`01-list-sales.php`](01-list-sales.php) | List a single page of sales for a date range and print each line. |
| [`02-iterate-sales.php`](02-iterate-sales.php) | Iterate every sale across pages with `iterate()`, aggregating units per SKU. |
| [`03-fetch-balances.php`](03-fetch-balances.php) | Read your settlement balance (current / available / held back). |
| [`04-low-stock-from-offers.php`](04-low-stock-from-offers.php) | Expand offers' `takealot_warehouse_stock` and flag low stock per region. |
| [`05-import-transactions.php`](05-import-transactions.php) | Iterate the transaction ledger for a date window and total by category. |
| [`06-list-returns.php`](06-list-returns.php) | List recent customer returns with their reason and outcome. |

## Tips

- **Read-only.** None of these scripts (and nothing in the SDK) write to your
  account. They only `GET`.
- **Mind the `limit` caps.** Sales/transactions allow up to `100` per page;
  offers/shipments up to `1000`; returns up to `100`. A larger page means fewer
  requests.
- **Rate limits are handled for you.** The client retries HTTP 429 automatically
  (see [`docs/guides/rate-limiting.md`](../docs/guides/rate-limiting.md)). If you
  still get a `RateLimitException`, the API was busy beyond the retry budget —
  wait and rerun.
- **Custom HTTP client.** The scripts rely on `php-http/discovery`. To inject a
  configured Guzzle (timeouts, proxy), see the
  [installation guide](../docs/guides/installation.md#alternative-http-clients).

## See also

- [Quickstart](../docs/guides/quickstart.md) — narrative version of
  `01-list-sales.php`.
- [Pagination](../docs/guides/pagination.md) — `list()` vs `iterate()`.
- [Error handling](../docs/guides/error-handling.md) — the exception classes
  any of these scripts can throw.
