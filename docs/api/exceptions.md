# Exceptions

> Every exception thrown by the SDK descends from `Sonnenglas\Takealot\Exceptions\TakealotException`. Catch that single class for blanket handling, or catch sub-types for precise control.

## Hierarchy

```text
\RuntimeException
└── Sonnenglas\Takealot\Exceptions\TakealotException        (abstract)
    └── ApiException                                        (statusCode, responseBody)
        ├── ValidationException
        ├── AuthenticationException
        ├── NotFoundException
        ├── RateLimitException                              (retryAfter)
        └── TransportException
```

Note that **all** the concrete exceptions extend `ApiException`, so a single
`catch (ApiException $e)` block always exposes `$e->statusCode` and
`$e->responseBody`.

In addition, the `Client` constructor throws a plain
`\InvalidArgumentException` when the API key is an empty string. That is a
programmer error, not a remote-API error, and does **not** descend from
`TakealotException`.

---

## TakealotException

```php
namespace Sonnenglas\Takealot\Exceptions;

abstract class TakealotException extends \RuntimeException
```

The abstract root of the SDK's exception tree. Catch this for a single "anything
from the Takealot SDK" handler. You cannot instantiate it directly.

---

## ApiException

```php
namespace Sonnenglas\Takealot\Exceptions;

class ApiException extends TakealotException
{
    public readonly int $statusCode;
    /** @var array<string, mixed> */
    public readonly array $responseBody;
}
```

Base class for **all** errors originating from an HTTP call — both the
status-mapped subclasses and unmapped or transport-level problems.

### Constructor

```php
public function __construct(
    string $message,
    int $statusCode,
    array $responseBody = [],   // array<string, mixed>
    ?\Throwable $previous = null,
)
```

The HTTP status is also passed to the parent `RuntimeException` as its code, so
`$e->getCode()` equals `$e->statusCode`.

### When is it thrown directly (not via a subclass)?

- The API returned a 4xx/5xx that is **not** `400`, `401`, `403`, `404`, or
  `429` — for example `500`, `502`, `503`. The message defaults to the API's
  error message (extracted from `message`, `title`, `detail`, or
  `errors[0]`), falling back to `"HTTP {statusCode} from Takealot API"`.
- The API returned a `2xx` whose body is not valid JSON, exceeds
  `MAX_RESPONSE_BYTES` (8 MiB), or cannot be hydrated into the expected DTO (a
  required field missing or of the wrong type). For a hydration failure the
  status code is `0` and the raw payload is preserved on `$responseBody`.

### Fields

| Field | Type | Description |
|-------|------|-------------|
| `$statusCode` | `int` | HTTP status code, or `0` for transport / hydration errors. |
| `$responseBody` | `array<string, mixed>` | Decoded JSON body when available, otherwise `[]`. |

### Catching pattern

```php
use Sonnenglas\Takealot\Exceptions\ApiException;

try {
    $client->sales()->list($params);
} catch (ApiException $e) {
    $logger->error('Takealot API call failed', [
        'status'  => $e->statusCode,
        'body'    => $e->responseBody,
        'message' => $e->getMessage(),
    ]);
    throw $e;
}
```

---

## ValidationException

```php
namespace Sonnenglas\Takealot\Exceptions;

final class ValidationException extends ApiException
```

**Thrown for HTTP 400** — the API rejected your query parameters. Common causes:
an out-of-range `limit`, an unparseable date, an invalid filter value, or an
expired/invalid continuation token. `$statusCode === 400`; `$responseBody`
typically contains the API's structured `errors` array.

**Action:** do not retry unchanged — fix the request. If you hit this paging
from a stored continuation token, treat it as "cursor invalid" and restart from
your filters.

---

## AuthenticationException

```php
namespace Sonnenglas\Takealot\Exceptions;

final class AuthenticationException extends ApiException
```

**Thrown for HTTP 401 and 403** — the `X-API-Key` is missing, invalid, or has
been deactivated. `$statusCode` is `401` or `403`.

> Generating a new key in the Seller Portal deactivates the previous one. A
> sudden burst of 403s often means the key was regenerated elsewhere.

**Action:** do not retry. Verify `TAKEALOT_API_KEY` is present, loaded
correctly, and still the active key on the account.

---

## NotFoundException

```php
namespace Sonnenglas\Takealot\Exceptions;

final class NotFoundException extends ApiException
```

**Maps HTTP 404** — a resource does not exist. The API returns an empty body for
404, so `$responseBody` is usually `[]`. `$statusCode === 404`.

In normal use you do **not** catch this: the single-item lookups (`getById()`,
`getBySku()`, `getByBarcode()`, `returns()->getById()`,
`shipments()->getById()`) catch the 404 internally and return `null` for a
missing item. Check for `null` instead:

```php
$offer = $client->offers()->getById($offerId);

if ($offer === null) {
    // no such offer
}
```

Collection `list()` calls never raise 404 for an empty result — they return a
`Page` with empty `items`. `NotFoundException` only surfaces if you call the
internal transport directly.

---

## RateLimitException

```php
namespace Sonnenglas\Takealot\Exceptions;

final class RateLimitException extends ApiException
{
    public readonly ?int $retryAfter;
}
```

**Thrown for HTTP 429 after the SDK exhausts its automatic retries.** By default
the client retries 429 up to `maxRetries` times honouring `Retry-After`; this
exception is what you get when that was not enough.

### Fields

| Field | Type | Description |
|-------|------|-------------|
| `$retryAfter` | `?int` | Seconds to wait before retrying, parsed from the `Retry-After` header. Accepts integer seconds or an RFC 7231 HTTP-date (a past date yields `0`). `null` when the header is missing or unparseable. |

### Catching pattern

```php
use Sonnenglas\Takealot\Exceptions\RateLimitException;

try {
    $client->transactions()->list($params);
} catch (RateLimitException $e) {
    $wait = $e->retryAfter ?? 30;
    // Reschedule off the request path rather than sleeping inline.
    ResumeImportJob::dispatch($params)->delay(now()->addSeconds($wait));
}
```

See the [rate-limiting guide](../guides/rate-limiting.md) for how retries work
before this is ever thrown.

---

## TransportException

```php
namespace Sonnenglas\Takealot\Exceptions;

final class TransportException extends ApiException
```

**Thrown when the underlying PSR-18 client never delivered the request** — DNS
failure, connection refused, TLS error, or timeout. `$statusCode === 0` because
no HTTP response was received.

The message is sanitised: it contains only the failing client's class name,
**never** the request bytes. Some PSR-18 clients embed the full outgoing request
(with the `X-API-Key` header) in their exception text; the SDK discards that and
keeps the original exception on `getPrevious()`.

**Action:** retry once or twice, then surface. A persistent `TransportException`
points at a network/DNS/firewall issue on your side or a Takealot outage.

```php
use Sonnenglas\Takealot\Exceptions\TransportException;

try {
    $client->sales()->list($params);
} catch (TransportException $e) {
    $logger->warning('Takealot unreachable', [
        'cause' => $e->getPrevious()?->getMessage(),  // safe: not the request bytes
    ]);
    throw $e;
}
```

---

## HTTP status mapping

| HTTP status | Exception class | Notes |
|-------------|-----------------|-------|
| `400` | `ValidationException` | Invalid query parameters / filters / expired token. |
| `401` | `AuthenticationException` | Missing / invalid API key. |
| `403` | `AuthenticationException` | Documented response for a missing or invalid `X-API-Key`. |
| `404` | `NotFoundException` | A missing resource. Single-item lookups catch this and return `null` instead. |
| `429` | `RateLimitException` (with `retryAfter`) | Thrown only after automatic retries are exhausted. |
| other 4xx / 5xx | `ApiException` | Includes `500`, `502`, `503`, and any other unmapped status. |
| (no HTTP — transport) | `TransportException` (`statusCode = 0`) | PSR-18 client failed. Original error on `getPrevious()`. |
| (no HTTP — bad body) | `ApiException` (`statusCode = 0` on hydration) | `2xx` body was malformed or unhydratable. Raw payload on `$responseBody`. |

---

## Catching strategies

### Blanket catch — anything from the SDK

```php
use Sonnenglas\Takealot\Exceptions\TakealotException;

try {
    $client->sales()->list($params);
} catch (TakealotException $e) {
    $logger->error('Takealot SDK failure', ['exception' => $e]);
    throw $e;
}
```

### Granular catch — separate handling per failure mode

```php
use Sonnenglas\Takealot\Exceptions\AuthenticationException;
use Sonnenglas\Takealot\Exceptions\RateLimitException;
use Sonnenglas\Takealot\Exceptions\ValidationException;
use Sonnenglas\Takealot\Exceptions\ApiException;

try {
    $page = $client->sales()->list($params);
} catch (AuthenticationException) {
    alert_oncall('Takealot API key rejected');
    throw;
} catch (ValidationException $e) {
    $logger->warning('Bad Takealot query', ['body' => $e->responseBody]);
    throw $e;
} catch (RateLimitException $e) {
    return retry_after(($e->retryAfter ?? 30));
} catch (ApiException $e) {
    // 5xx, transport (statusCode 0), malformed body, etc.
    $logger->error('Takealot unexpected', ['status' => $e->statusCode]);
    throw $e;
}
```

## See also

- [Resources](resources.md) — the methods that emit these exceptions.
- [Error handling guide](../guides/error-handling.md) — the full decision matrix
  and retry strategy.
- [Rate limiting guide](../guides/rate-limiting.md) — automatic 429 retry.
