# Changelog

All notable changes to `sonnenglas/takealot-php-sdk` are documented here. The
format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the
project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

_Nothing yet._

## [1.0.1] - 2026-06-23

### Changed

- Package author metadata and README credits now list Przemek Peron
  (`przemek@sonnenglas.net`) instead of the generic SONNENGLAS label.

## [1.0.0] - 2026-06-20

First stable release. A framework-agnostic, read-only PHP client for the
[Takealot Marketplace API](https://marketplace-api.takealot.com/v1) at
`https://marketplace-api.takealot.com/v1`.

### Added

- **`Client`** — the single entry point. Construct with your seller API key
  (`new Client(apiKey: ...)`); the PSR-18 HTTP client and PSR-17 request factory
  are auto-discovered via `php-http/discovery`, or can be injected for testing
  and custom configuration. Authenticates every request with the `X-API-Key`
  header.
- **Read access to the seller API surface**, exposed through lazy resource
  accessors:
  - **Sales** (`$client->sales()`) — `GET /sales`.
  - **Offers** (`$client->offers()`) — `GET /offers`, plus single-offer lookup
    by id, SKU, and barcode.
  - **Transactions** (`$client->transactions()`) — `GET /transactions`, the
    financial ledger.
  - **Balances** (`$client->balances()`) — `GET /balances`, disbursement
    information.
  - **Returns** (`$client->returns()`) — `GET /returns` and
    `GET /returns/{id}`.
  - **Shipments** (`$client->shipments()`) — `GET /shipments` and
    `GET /shipments/{id}`.
  - **Facilities** (`$client->facilities()`) — `GET /facilities/get_enabled_regions`.
  - **Seller** (`$client->seller()`) — `GET /seller`, account information.
- **Continuation-token pagination.** Collection resources return a typed
  `Page<T>` exposing `$items`, `$continuationToken`, `$count`, and `hasMore()`.
  Each collection resource also offers `iterate()`, a lazy `Generator` that
  transparently follows the continuation token across every page.
- **Automatic rate-limit handling.** HTTP 429 responses are retried
  automatically, honouring the `Retry-After` header (integer seconds or
  HTTP-date) and falling back to exponential backoff, capped at 60 s per
  attempt. Configurable via the `maxRetries` constructor argument (default 3).
- **Typed exception hierarchy** rooted at `TakealotException`:
  `ValidationException` (400), `AuthenticationException` (401/403),
  `NotFoundException` (404), `RateLimitException` (429, with `$retryAfter`),
  `TransportException` (PSR-18 failures), and `ApiException` for everything
  else. `ApiException` carries `$statusCode` and the decoded `$responseBody`.
- **Type-safe DTOs** with strict `fromArray()` hydration that fails loudly on
  malformed upstream payloads (`Sale`, plus the shapes for the remaining
  resources).
- **String-backed enums** for the API's constrained values: `Region`,
  `OfferStatus`, `TransactionType` (with `category()` / `isCharge()` /
  `isPayment()` / `isReversal()` / `isDisbursement()` helpers),
  `ShipmentType`, `PurchaseOrderState`, `ReturnReason`, and
  `ReturnOutcomeStatus`.
- **Hardened by default** — 8 MiB response body cap, JSON depth limit of 64, and
  PSR-18 transport-error wrapping that scrubs the `X-API-Key` header from any
  leaked exception message.
- **PHPStan level 9**, strict types throughout, and a PHPUnit suite driven by
  `php-http/mock-client`.
- Documentation under `docs/` (guides + API reference) and runnable scripts
  under `examples/`.

[Unreleased]: https://github.com/sonnenglas/takealot-php-sdk/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/sonnenglas/takealot-php-sdk/releases/tag/v1.0.0
