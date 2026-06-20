# Sonnenglas\Takealot\Client

> Top-level entry point. Holds the API key and PSR-18 / PSR-17 dependencies, and exposes lazy accessors for the API resources.

```php
namespace Sonnenglas\Takealot;

final class Client
```

The `Client` is the single object your application should construct. Once
created it is effectively stateless — it can safely be reused for the lifetime
of the process and stored as a singleton in a DI container.

## Constants

| Constant | Type | Value | Description |
|----------|------|-------|-------------|
| `Client::DEFAULT_BASE_URI` | `string` | `'https://marketplace-api.takealot.com/v1'` | The production Marketplace API base URI. Used when no `$baseUri` is supplied. |
| `Client::VERSION` | `string` | `'1.0.0'` | Current SDK version. Embedded in the `User-Agent` header sent on every request. |

## Constructor

### `__construct(...)`

> Build a `Client` bound to a Takealot seller API key and optional PSR HTTP dependencies.

**Signature:**

```php
public function __construct(
    string $apiKey,
    ?\Psr\Http\Client\ClientInterface $httpClient = null,
    ?\Psr\Http\Message\RequestFactoryInterface $requestFactory = null,
    ?string $baseUri = null,
    int $maxRetries = 3,
    ?\Sonnenglas\Takealot\Http\Sleeper $sleeper = null,
)
```

**Parameters:**

| Name | Type | Required | Default | Description |
|------|------|----------|---------|-------------|
| `$apiKey` | `string` | yes | — | Your Takealot Seller API key. Sent as `X-API-Key` on every request. Must be non-empty. |
| `$httpClient` | `?Psr\Http\Client\ClientInterface` | no | `Psr18ClientDiscovery::find()` | Any PSR-18 client. When `null`, `php-http/discovery` finds an installed client (Guzzle 7 recommended). |
| `$requestFactory` | `?Psr\Http\Message\RequestFactoryInterface` | no | `Psr17FactoryDiscovery::findRequestFactory()` | PSR-17 request factory. Discovered when `null`. |
| `$baseUri` | `?string` | no | `Client::DEFAULT_BASE_URI` | Override the API base URI. Trailing slashes are normalised. |
| `$maxRetries` | `int` | no | `3` | Maximum automatic retries on HTTP 429. `0` disables retrying. See [rate limiting](../guides/rate-limiting.md). |
| `$sleeper` | `?Http\Sleeper` | no | `new UsleepSleeper()` | Strategy for waiting between retries. Inject a no-op implementation in tests to skip backoff delays. |

> Unlike a write-capable SDK, there is **no `streamFactory` argument** — the
> client only issues `GET` requests, which carry no body.

**Throws:**

- `\InvalidArgumentException` — when `$apiKey` is an empty string. Thrown
  immediately at construction, before any HTTP call.
- PSR discovery throws (e.g. `Http\Discovery\Exception\NotFoundException`) at
  construction time if no PSR-18 client or PSR-17 request factory is installed
  and you did not inject one.

**Example — minimal:**

```php
use Sonnenglas\Takealot\Client;

$client = new Client(apiKey: getenv('TAKEALOT_API_KEY'));
```

**Example — fully injected (custom Guzzle, more retries):**

```php
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Psr7\HttpFactory;
use Sonnenglas\Takealot\Client;

$client = new Client(
    apiKey:         getenv('TAKEALOT_API_KEY'),
    httpClient:     new Guzzle(['timeout' => 30.0, 'connect_timeout' => 5.0]),
    requestFactory: new HttpFactory(),
    maxRetries:     5,
);
```

## Resource accessors

Each accessor returns a lazily-instantiated, memoised resource — the same
instance on every subsequent call. See the [resources reference](resources.md)
for the methods on each.

| Method | Returns | Wraps |
|--------|---------|-------|
| `sales()` | `Resources\Sales` | `GET /sales` |
| `offers()` | `Resources\Offers` | `GET /offers`, `GET /offers/{id}`, `GET /offers/by_sku/{sku}`, `GET /offers/by_barcode/{barcode}` |
| `transactions()` | `Resources\Transactions` | `GET /transactions` |
| `balances()` | `Resources\Balances` | `GET /balances` |
| `returns()` | `Resources\Returns` | `GET /returns`, `GET /returns/{id}` |
| `shipments()` | `Resources\Shipments` | `GET /shipments`, `GET /shipments/{id}` |
| `facilities()` | `Resources\Facilities` | `GET /facilities/get_enabled_regions` |
| `seller()` | `Resources\Seller` | `GET /seller` |

**Example:**

```php
$page     = $client->sales()->list(['order_date__gte' => '2026-06-01']);
$offer    = $client->offers()->getBySku('GLAS-CLASSIC-250');
$balances = $client->balances()->get();
```

> **Availability.** `sales()` is the reference implementation and is stable. The
> remaining accessors follow the same established pattern and are documented
> against the API; consult the [CHANGELOG](../../CHANGELOG.md) for which
> resources ship in the version you have installed.

## Methods

### `getBaseUri()`

> Return the base URI this client is configured for.

**Signature:**

```php
public function getBaseUri(): string
```

**Returns:** `string` — the base URI passed in the constructor, or
`Client::DEFAULT_BASE_URI` if none was supplied.

**Example:**

```php
$client = new Client(apiKey: 'key_abc');

echo $client->getBaseUri();   // 'https://marketplace-api.takealot.com/v1'
```

---

## Configuring an HTTP client

The SDK is PSR-18 compliant and works with any conforming client. By default it
discovers one through `php-http/discovery`. `Psr18ClientDiscovery::find()` is
only a fallback for the common case where exactly one PSR-18 client is installed
and no advanced configuration is needed. As soon as you need timeouts, proxies,
middleware, or instrumentation, inject the client yourself (see the example
above and the [installation guide](../guides/installation.md#alternative-http-clients)).

## Custom base URI

```php
$client = new Client(
    apiKey:  'key_abc',
    baseUri: 'http://localhost:8000/v1',   // the spec's local dev / testing server
);
```

Override `$baseUri` to point at the OpenAPI spec's local development server, a
recording proxy, or an internal gateway. The default production value is correct
for live seller accounts.

## Thread-safety and instantiation pattern

`Client` is stateless apart from lazily caching the resource instances inside
private properties. PHP is single-threaded per request, so this caching is safe.
Treat `Client` as a long-lived dependency:

- **Laravel:** bind as a singleton in a service provider.
- **Symfony:** declare as an autowired service (default shared lifetime).
- **Plain PHP:** construct once at the top of the request and pass it down.

Constructing a new `Client` per call is wasteful but not unsafe — the underlying
PSR-18 client and PSR-17 factory are themselves expected to be shareable.

## See also

- [Resources](resources.md) — the methods exposed by each accessor.
- [Rate limiting & retries](../guides/rate-limiting.md) — `maxRetries` and
  `Sleeper`.
- [Installation guide](../guides/installation.md) — Composer + framework
  bootstrap details.
