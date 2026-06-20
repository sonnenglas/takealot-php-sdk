# Rate limiting & retries

The SDK handles HTTP 429 (Too Many Requests) responses automatically so that a
transient burst against Takealot's rate limiter does not fail your request. This
guide explains exactly what it does, how to tune it, and how to keep retries
out of your test suite's wall-clock time.

## What the SDK does on a 429

When a request comes back with status `429`, the `HttpClient` retries it
in-process instead of throwing immediately:

1. It reads the `Retry-After` response header.
   - An **integer** is treated as seconds to wait.
   - An **HTTP-date** (RFC 7231, e.g. `Wed, 21 Oct 2026 07:28:00 GMT`) is
     converted to a number of seconds from now; a date already in the past
     yields `0` (retry immediately).
2. If `Retry-After` is missing or unparseable, it falls back to **exponential
   backoff**: 1s, 2s, 4s, … doubling each attempt.
3. Either way, the wait is **capped at 60 seconds per attempt**.
4. It repeats up to `maxRetries` times (default `3`). If the response is still
   `429` after the last allowed retry, it throws
   [`RateLimitException`](error-handling.md#ratelimitexception-http-429), which
   exposes `$retryAfter` for your own scheduling.

Only `429` is retried. Other failures (`4xx`, `5xx`, transport errors) are
mapped straight to their exceptions without retrying — see
[error handling](error-handling.md).

## Tuning `maxRetries`

The retry budget is a constructor argument:

```php
use Sonnenglas\Takealot\Client;

// Default: up to 3 automatic retries.
$client = new Client(apiKey: $key);

// More patient — good for large overnight imports.
$client = new Client(apiKey: $key, maxRetries: 6);

// Fail fast — no automatic retries; you handle 429 yourself.
$client = new Client(apiKey: $key, maxRetries: 0);
```

With `maxRetries: 0` the very first `429` throws `RateLimitException`
immediately, giving you full control over backoff.

### How long can a call block?

Each retry waits at most 60 seconds, and the default is 3 retries, so a
worst-case run of 429s can block the calling thread for up to ~3 minutes before
throwing. Keep that in mind for code on a web request path — prefer running
imports from a queue or a scheduled command (see the
[Laravel integration guide](laravel-integration.md)).

## Reacting to `RateLimitException`

If retries are exhausted, the exception tells you how long the API wanted you to
wait. The right response is almost always to **reschedule off the current
thread** rather than sleep:

```php
use Sonnenglas\Takealot\Exceptions\RateLimitException;

try {
    foreach ($client->sales()->iterate($params) as $sale) {
        $importer->store($sale);
    }
} catch (RateLimitException $e) {
    $delay = $e->retryAfter ?? 60;
    ResumeImportJob::dispatch($params)->delay(now()->addSeconds($delay));
}
```

## Being a good API citizen

Automatic retries are a safety net, not a license to hammer the API. To stay
well under the limit in the first place:

- **Use a large `limit`.** Fewer, larger pages mean fewer requests. Sales and
  transactions allow up to `100` per page; offers and shipments up to `1000`.
- **Filter server-side.** Push date ranges and status filters into the query
  (`order_date__gte`, `transaction_type__in`, …) instead of fetching everything
  and filtering in PHP.
- **Select only the fields you need** with the `fields` parameter to shrink
  responses.
- **Avoid concurrent imports of the same data.** Run a single worker per data
  type rather than many in parallel competing for the same rate budget.
- **Schedule heavy syncs off-peak.**

## Making retries instant in tests

The retry delay is performed through a small `Sleeper` interface so tests never
actually pause. Inject a no-op implementation and your 429-retry assertions run
in microseconds:

```php
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use Http\Mock\Client as MockClient;
use Sonnenglas\Takealot\Http\HttpClient;
use Sonnenglas\Takealot\Http\Sleeper;
use Sonnenglas\Takealot\Resources\Sales;

$noopSleeper = new class implements Sleeper {
    public function sleep(int $milliseconds): void
    {
        // Do nothing — tests must not block on retry backoff.
    }
};

$mock = new MockClient();
// First response 429, second response succeeds.
$mock->addResponse(new Response(429, ['Retry-After' => '5'], ''));
$mock->addResponse(new Response(200, [], json_encode([
    'items' => [],
    'limit' => 20,
], JSON_THROW_ON_ERROR)));

$http = new HttpClient(
    apiKey:         'key_test',
    baseUri:        'https://marketplace-api.takealot.com/v1',
    httpClient:     $mock,
    requestFactory: new HttpFactory(),
    maxRetries:     3,
    sleeper:        $noopSleeper,
);

$sales = new Sales($http);
$page = $sales->list(); // transparently retried; returns the 200 page
```

The same `sleeper` argument is available on the `Client` constructor.

## Next steps

- [Error handling](error-handling.md) — the full exception hierarchy, including
  what happens when retries run out.
- [Pagination](pagination.md) — using a large `limit` to reduce request count.
- [Exceptions API reference](../api/exceptions.md) — `RateLimitException` and
  `$retryAfter`.
