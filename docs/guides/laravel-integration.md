# Laravel integration

A concrete pattern for using `sonnenglas/takealot-php-sdk` in a Laravel
application: config, a container binding, and a scheduled sync command.

This guide assumes Laravel 10 or newer. The SDK has no Laravel-specific code —
everything below is plain Laravel that happens to consume a framework-agnostic
library.

## Config

Takealot is an external service, so the idiomatic home for its key is
`config/services.php` rather than a dedicated config file:

```php
// config/services.php

return [

    // ...other services...

    'takealot' => [
        'api_key' => env('TAKEALOT_API_KEY'),
    ],

];
```

In `.env`:

```dotenv
TAKEALOT_API_KEY=your_seller_api_key_here
```

Remember the Laravel rule: only read environment variables inside config files.
In application code use `config('services.takealot.api_key')`, **not**
`env('TAKEALOT_API_KEY')` — once you run `php artisan config:cache`, `env()`
returns `null` at runtime.

## Service provider binding

Bind the SDK `Client` as a singleton so the container builds it once per
request/worker and you can type-hint it anywhere:

```php
<?php

namespace App\Providers;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Sonnenglas\Takealot\Client;

final class TakealotServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Client::class, static function (Application $app): Client {
            $apiKey = $app['config']->get('services.takealot.api_key');

            if (! is_string($apiKey) || $apiKey === '') {
                throw new \RuntimeException('TAKEALOT_API_KEY is not configured.');
            }

            return new Client(
                apiKey:     $apiKey,
                // Bump retries for long-running background syncs.
                maxRetries: 5,
            );
        });
    }
}
```

Register it in `config/app.php` (or `bootstrap/providers.php` on Laravel 11+):

```php
'providers' => ServiceProvider::defaultProviders()->merge([
    App\Providers\TakealotServiceProvider::class,
])->toArray(),
```

Now any constructor or controller can ask for the client:

```php
use Sonnenglas\Takealot\Client;

public function __construct(private readonly Client $takealot) {}
```

### Optional: inject a configured Guzzle client

If you want a custom timeout or proxy, build the PSR-18 client yourself inside
the binding (the SDK only needs a client and a request factory — no stream
factory):

```php
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Psr7\HttpFactory;

return new Client(
    apiKey:         $apiKey,
    httpClient:     new GuzzleClient(['timeout' => 30, 'connect_timeout' => 5]),
    requestFactory: new HttpFactory(),
    maxRetries:     5,
);
```

## A scheduled sync command

The natural way to use a read-only API in Laravel is a scheduled command that
pulls new data and persists it. This one imports the day's sales idempotently —
`updateOrCreate` keyed on `order_item_id` makes re-runs safe.

```php
<?php

namespace App\Console\Commands;

use App\Models\TakealotSale;
use Illuminate\Console\Command;
use Sonnenglas\Takealot\Client;
use Sonnenglas\Takealot\Exceptions\RateLimitException;
use Sonnenglas\Takealot\Exceptions\TakealotException;

final class ImportTakealotSales extends Command
{
    protected $signature = 'takealot:import-sales {--since=}';

    protected $description = 'Import Takealot marketplace sales since a given date (default: yesterday)';

    public function handle(Client $takealot): int
    {
        $since = $this->option('since') ?? now()->subDay()->toDateString();

        $this->info("Importing Takealot sales since {$since}...");

        $imported = 0;

        try {
            foreach ($takealot->sales()->iterate(['order_date__gte' => $since, 'limit' => 100]) as $sale) {
                TakealotSale::updateOrCreate(
                    ['order_item_id' => $sale->orderItemId],
                    [
                        'order_id'       => $sale->orderId,
                        'order_date'     => $sale->orderDate,
                        'sale_status'    => $sale->saleStatus,
                        'sku'            => $sale->sku,
                        'offer_id'       => $sale->offerId,
                        'quantity'       => $sale->quantity,
                        'selling_price'  => $sale->sellingPrice,
                        'total_fees'     => $sale->totalFees,
                        'sales_region'   => $sale->salesRegion,
                    ],
                );

                $imported++;
            }
        } catch (RateLimitException $e) {
            $this->warn("Rate limited; retries exhausted. Retry after {$e->retryAfter}s.");

            return self::FAILURE;
        } catch (TakealotException $e) {
            $this->error("Takealot API error ({$e->getCode()}): {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->info("Imported/updated {$imported} sales.");

        return self::SUCCESS;
    }
}
```

Schedule it in `app/Console/Kernel.php` (or `routes/console.php` on newer
Laravel):

```php
use App\Console\Commands\ImportTakealotSales;

$schedule->command(ImportTakealotSales::class)
    ->hourly()
    ->withoutOverlapping()      // never run two imports at once
    ->runInBackground();
```

`withoutOverlapping()` is important: running one importer at a time keeps you
well under Takealot's rate limit (see the
[rate-limiting guide](rate-limiting.md)).

## Heavy syncs belong on the queue

For a full back-fill (months of sales, the whole transaction ledger), dispatch a
queued job rather than blocking a web request or a single command run — a worst
case run of 429 retries can block the calling thread for minutes:

```php
use Sonnenglas\Takealot\Client;
use Sonnenglas\Takealot\Exceptions\RateLimitException;

final class BackfillTakealotTransactions implements ShouldQueue
{
    public function __construct(
        public readonly string $createdAtGte,
        public readonly string $createdAtLte,
    ) {}

    public function handle(Client $takealot): void
    {
        try {
            foreach ($takealot->transactions()->iterate([
                'created_at__gte' => $this->createdAtGte,
                'created_at__lte' => $this->createdAtLte,
                'limit'           => 100,
            ]) as $transaction) {
                // ...persist...
            }
        } catch (RateLimitException $e) {
            // Requeue from where the API told us to wait.
            $this->release($e->retryAfter ?? 60);
        }
    }
}
```

> The transactions endpoint allows a maximum date range of 180 days per query
> (default: the last 30 days). For a longer back-fill, dispatch one job per
> 180-day window.

## Common pitfalls

- **Using `env()` outside config.** `php artisan config:cache` makes `env()`
  return `null` at runtime. Always read `config('services.takealot.api_key')`.
- **Sleeping on the request thread.** Run imports from the scheduler or the
  queue, not from a controller — 429 retries can add minutes of latency.
- **Forgetting `withoutOverlapping()`.** Two concurrent imports double your
  request rate and fight over the same rate-limit budget.
- **Non-idempotent persistence.** Use `updateOrCreate` keyed on a stable id
  (`order_item_id`, `transaction_id`) so re-runs and overlapping date ranges do
  not create duplicates.

## Next steps

- [Pagination](pagination.md) — the `iterate()` generator used above.
- [Rate limiting & retries](rate-limiting.md) — tuning `maxRetries` for
  background work.
- [Error handling](error-handling.md) — the exception subclasses the command
  catches.
