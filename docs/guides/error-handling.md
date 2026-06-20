# Error handling

A practical guide to the SDK's exception hierarchy: which exception you get for
which condition, which ones to retry, which ones to surface, and what to log.

## Why

The Takealot API can fail your request for several distinct reasons, and they
mean very different things. A `400` is your fault and will never succeed no
matter how often you retry; a `429` will succeed once you back off (and the SDK
already retries it for you); a `5xx` is Takealot's fault. The SDK maps each into
a distinct exception subclass so you do not have to `grep` on status codes.

## The hierarchy

```text
RuntimeException
└── Sonnenglas\Takealot\Exceptions\TakealotException   (abstract — never thrown directly)
    └── ApiException                                   (statusCode, responseBody)
        ├── ValidationException                        (HTTP 400)
        ├── AuthenticationException                    (HTTP 401 / 403)
        ├── NotFoundException                          (HTTP 404)
        ├── RateLimitException                         (HTTP 429, exposes $retryAfter)
        └── TransportException                         (PSR-18 failure, statusCode 0)
```

Every exception you can catch from this SDK extends `TakealotException`. The
`InvalidArgumentException` thrown by the `Client` constructor when the API key
is empty is a plain PHP `\InvalidArgumentException` — it is a programmer error,
not a runtime API condition, and is not part of this hierarchy.

Note that **all** the leaf classes extend `ApiException`, so a single
`catch (ApiException $e)` block always gives you `$e->statusCode` and
`$e->responseBody`.

### `ApiException` (base, and the catch-all)

The base class for anything that talked to the API. Surface attributes:

```php
$e->statusCode      // int — HTTP status, or 0 for transport errors
$e->responseBody    // array<string, mixed> — decoded JSON error body (or [])
$e->getMessage()    // the API's error message, or "HTTP <code> from Takealot API"
$e->getCode()       // same as the HTTP status code
$e->getPrevious()   // for transport / JSON errors, the underlying exception
```

`ApiException` is thrown **directly** (not via a subclass) for:

- Any 4xx/5xx that is not `400`, `401`, `403`, `404`, or `429` — e.g. `500`,
  `502`, `503`.
- A `2xx` response whose body is not valid JSON, exceeds the 8 MiB cap, or
  cannot be hydrated into the expected DTO (a required field missing or of the
  wrong type). The raw payload is preserved on `$responseBody`.

**Action.** For 5xx: retry with exponential backoff (a few attempts). For a
malformed-response `ApiException`: treat as a bug or an upstream incident —
surface and log `$responseBody`.

### `ValidationException` (HTTP 400)

Your query parameters were wrong — an out-of-range `limit`, an unparseable date,
a filter value the API rejects, or a continuation token that has expired.

**Action. Do not retry as-is.** Fix the request. If you hit this while paging
from a stored continuation token, treat it as "cursor no longer valid" and
restart from your filters.

### `AuthenticationException` (HTTP 401 / 403)

The API key is missing, invalid, or has been deactivated. Remember that
generating a new key in the Seller Portal **deactivates** the previous one — a
sudden flood of 403s often means someone regenerated the key.

**Action. Do not retry.** Surface to operations. Verify `TAKEALOT_API_KEY` is
present, loaded correctly, and still the active key on the account.

### `NotFoundException` (HTTP 404)

The API returned 404 for a resource that does not exist. The API returns an
empty body for 404, so `$e->responseBody` is usually `[]`.

In practice you rarely catch this yourself: the single-item lookups
(`offers()->getById()`, `getBySku()`, `getByBarcode()`,
`returns()->getById()`, `shipments()->getById()`) **catch the 404 internally and
return `null`** for a missing item. So the idiomatic "not found" check is a null
check, not a try/catch:

```php
$offer = $client->offers()->getById($offerId);

if ($offer === null) {
    return; // no such offer — caller decides what that means
}
```

`NotFoundException` therefore only surfaces if you call the underlying transport
directly. **Action. Do not retry.**

> Collection endpoints (`list()`) do **not** raise 404 for an empty result —
> they return a `Page` with an empty `items` array.

### `RateLimitException` (HTTP 429)

You hit the rate limit **and the SDK exhausted its automatic retries**. By
default the client already retries 429 up to `maxRetries` times, honouring
`Retry-After`; this exception is what you get when that was not enough.

It exposes `$retryAfter` (seconds) parsed from the `Retry-After` header. It is
`null` if the header was missing or unparseable.

**Action.** Back off further and retry later — ideally off the request path
(e.g. reschedule a queue job). See the
[rate-limiting guide](rate-limiting.md) for the full picture.

```php
use Sonnenglas\Takealot\Exceptions\RateLimitException;

try {
    $page = $client->sales()->list($params);
} catch (RateLimitException $e) {
    $wait = $e->retryAfter ?? 30;
    // Reschedule rather than sleep on a web request:
    ImportSalesJob::dispatch($params)->delay(now()->addSeconds($wait));
}
```

### `TransportException` (no HTTP response)

The underlying PSR-18 client never got a response — DNS failure, connection
refused, TLS error, or timeout. `statusCode` is `0`.

Crucially, the message is sanitised: it contains only the failing client's
class name, **never** the request bytes, because some PSR-18 clients embed the
full outgoing request (with the `X-API-Key` header) in their exception text. The
original exception is available via `getPrevious()` if you really need it.

**Action.** Retry once or twice, then surface. A persistent `TransportException`
usually means a network/DNS/firewall problem on your side, or a Takealot
outage.

## Decision matrix

| Exception | HTTP | Auto-retried by SDK? | Your action |
|-----------|------|----------------------|-------------|
| `ValidationException` | 400 | No | Fix the request; restart paging if a token expired. |
| `AuthenticationException` | 401/403 | No | Check / rotate the API key. Surface to ops. |
| `NotFoundException` | 404 | No | Rare — lookups return `null` instead. Handle the `null`. |
| `RateLimitException` | 429 | **Yes** (up to `maxRetries`) | Back off further, reschedule off the request path. |
| `TransportException` | — (0) | No | Retry once or twice, then surface. |
| `ApiException` (other) | 5xx etc. | No | Retry 5xx with backoff; surface malformed responses. |

## Strategy: catch wide, then narrow

Catch `TakealotException` at the top of your domain operation, and catch the
concrete subclasses you want to treat specially first:

```php
use Sonnenglas\Takealot\Exceptions\AuthenticationException;
use Sonnenglas\Takealot\Exceptions\NotFoundException;
use Sonnenglas\Takealot\Exceptions\RateLimitException;
use Sonnenglas\Takealot\Exceptions\ValidationException;
use Sonnenglas\Takealot\Exceptions\ApiException;
use Sonnenglas\Takealot\Exceptions\TakealotException;

try {
    $page = $client->sales()->list($params);
} catch (AuthenticationException $e) {
    $logger->critical('Takealot API key rejected — regenerated?', ['code' => $e->statusCode]);
    throw $e;
} catch (ValidationException $e) {
    $logger->warning('Bad Takealot query', ['body' => $e->responseBody]);
    throw $e;
} catch (RateLimitException $e) {
    // Reschedule; the SDK already retried in-process.
    ImportSalesJob::dispatch($params)->delay(now()->addSeconds($e->retryAfter ?? 30));
    return;
} catch (ApiException $e) {
    // 5xx, malformed response, transport error (statusCode 0), etc.
    $logger->error('Takealot API error', ['status' => $e->statusCode, 'body' => $e->responseBody]);
    throw $e;
} catch (TakealotException $e) {
    // Fallback — should be unreachable if the catches above are exhaustive.
    $logger->error('Unhandled Takealot error', ['class' => $e::class]);
    throw $e;
}
```

## Logging best practices

- **Never log the API key.** Do not dump the `Client` or the outgoing PSR-7
  request — its `X-API-Key` header carries the secret. The SDK already strips it
  from transport-error messages; do not undo that by logging request blobs.
- **Log `$statusCode` and `$responseBody`.** They are the fastest way to
  understand a `ValidationException` or an unexpected `ApiException`.
- **Count `AuthenticationException` separately.** A baseline of zero with an
  alert on the first one catches an accidentally rotated key immediately.

## Common pitfalls

- **Catching `\Exception` and assuming you handled Takealot.** You will silently
  catch unrelated runtime errors. Catch `TakealotException` (or its subclasses)
  explicitly.
- **Retrying `ValidationException`.** It will never succeed unchanged.
- **Sleeping on `RateLimitException` inside a web request.** The SDK already
  burned `maxRetries` attempts (and their waits) before throwing — sleeping
  again on the request thread compounds the latency. Reschedule instead.
- **Treating an empty `list()` result as an error.** Empty collections return an
  empty `Page`, not an exception.

## Next steps

- [Rate limiting & retries](rate-limiting.md) — how 429 retry works before this
  exception is ever thrown.
- [Exceptions API reference](../api/exceptions.md) — every property of every
  exception class.
