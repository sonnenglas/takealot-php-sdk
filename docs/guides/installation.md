# Installation

This guide walks you through installing `sonnenglas/takealot-php-sdk` from
scratch and verifying the install is healthy before you write any integration
code.

## Why

The SDK is **framework-agnostic** and built against
[PSR-18 (HTTP client)](https://www.php-fig.org/psr/psr-18/),
[PSR-17 (HTTP factories)](https://www.php-fig.org/psr/psr-17/) and
[PSR-7 (HTTP messages)](https://www.php-fig.org/psr/psr-7/). You can drop it
into Laravel, Symfony, Slim, a CLI script, or any modern PHP project without an
adapter.

The only required runtime dependency the SDK does not declare is a concrete
PSR-18 HTTP client — you pick the one that fits your stack.

## Requirements

- **PHP 8.2 or newer.** The SDK uses
  [readonly properties](https://www.php.net/manual/en/language.oop5.properties.php#language.oop5.properties.readonly-properties),
  [enums](https://www.php.net/manual/en/language.enumerations.php),
  and [named arguments](https://www.php.net/manual/en/functions.arguments.php#functions.named-arguments).
- **A PSR-18 HTTP client.** [Guzzle 7](https://docs.guzzlephp.org/) is the
  recommended default. Any compliant client works.
- **Composer 2.x.** The package is autoload-only; no installer scripts run.
- **A Takealot Seller API key.** Generate one in the
  [Takealot Seller Portal](https://seller.takealot.com/) under **Settings → API
  Access**. Only one key can be active per account at a time — generating a new
  key deactivates the old one.

Check your PHP version:

```bash
php -v
```

If you see anything older than `8.2.0`, upgrade before continuing.

## How

### 1. Add the package to your project

```bash
composer require sonnenglas/takealot-php-sdk
```

This pulls in the SDK and the PSR contract packages (`psr/http-client`,
`psr/http-factory`, `psr/http-message`), plus `php-http/discovery`, which
auto-wires whichever concrete PSR-18 / PSR-17 implementation is installed.

To pin to the current major (recommended for production):

```bash
composer require sonnenglas/takealot-php-sdk:^1.0
```

From `1.0.0` onward the package follows [semantic versioning](https://semver.org/)
— breaking changes only land in a new major. See [`CHANGELOG.md`](../../CHANGELOG.md).

### 2. Install a PSR-18 client (if you do not already have one)

If your project does not yet depend on a PSR-18 client, install Guzzle:

```bash
composer require guzzlehttp/guzzle
```

`php-http/discovery` detects it automatically — the SDK constructor needs no
extra configuration.

If you are unsure what you already have, run:

```bash
composer show | grep -E 'guzzle|http-client|symfony/http-client'
```

If you see `guzzlehttp/guzzle`, `symfony/http-client` with `nyholm/psr7`, or
another PSR-18 client, discovery will work and you can skip the explicit Guzzle
install.

### 3. Store your API key

Keep the key out of source code. Export it as an environment variable:

```bash
export TAKEALOT_API_KEY=your_seller_api_key_here
```

In a framework, load it through config (e.g. `config('services.takealot.api_key')`
in Laravel) rather than referencing the environment variable directly in your
application code.

### 4. Verify the install

Create a tiny script — `verify-takealot.php` — and run it:

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use Sonnenglas\Takealot\Client;

$client = new Client(apiKey: 'dummy_key_for_verification');

echo "SDK version:   " . Client::VERSION . PHP_EOL;
echo "API base URI:  " . $client->getBaseUri() . PHP_EOL;
echo "Install OK." . PHP_EOL;
```

```bash
php verify-takealot.php
```

Expected output:

```
SDK version:   1.0.0
API base URI:  https://marketplace-api.takealot.com/v1
Install OK.
```

If you see a discovery exception (e.g. `NoCandidateFoundException`), you do not
yet have a PSR-18 client installed — go back to step 2.

If you see `Class "Sonnenglas\Takealot\Client" not found`, your autoloader is
not loaded — make sure the `require` line points at the correct
`vendor/autoload.php`.

> The constructor throws `InvalidArgumentException` only if you pass an **empty**
> API key. Any non-empty string constructs successfully; whether the key is
> valid is determined on the first real request (a bad key returns
> `AuthenticationException`).

## Alternative HTTP clients

You only need to inject a custom client when you want behaviour discovery
cannot give you — a different timeout, a retry middleware, a corporate proxy, or
an in-memory mock in tests. Wire it manually via the constructor.

The SDK makes only `GET` requests, so it needs a PSR-18 client and a PSR-17
**request** factory — there is no stream factory argument.

### Guzzle with custom configuration

```php
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Psr7\HttpFactory;
use Sonnenglas\Takealot\Client;

$guzzle = new GuzzleClient([
    'timeout'         => 15,
    'connect_timeout' => 5,
    'proxy'           => getenv('HTTP_PROXY') ?: null,
]);

$client = new Client(
    apiKey:         getenv('TAKEALOT_API_KEY'),
    httpClient:     $guzzle,
    requestFactory: new HttpFactory(),
);
```

### Symfony HttpClient (PSR-18 bridge)

```bash
composer require symfony/http-client nyholm/psr7
```

```php
use Nyholm\Psr7\Factory\Psr17Factory;
use Sonnenglas\Takealot\Client;
use Symfony\Component\HttpClient\Psr18Client;

$client = new Client(
    apiKey:         getenv('TAKEALOT_API_KEY'),
    httpClient:     new Psr18Client(),
    requestFactory: new Psr17Factory(),
);
```

## Next steps

- [Quickstart](quickstart.md) — list your first sales in five minutes.
- [Pagination](pagination.md) — walk large result sets.
- [Laravel integration](laravel-integration.md) — service container wiring.
