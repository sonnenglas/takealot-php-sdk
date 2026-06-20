# API Reference

Complete reference for the public symbols in `sonnenglas/takealot-php-sdk`
(v1.0.0). Every signature, parameter type, exception, and constant on these
pages reflects what is in `src/`.

## Class index

| Class | Purpose |
|-------|---------|
| [`Sonnenglas\Takealot\Client`](client.md) | Top-level entry point. Wires PSR-18 / PSR-17 dependencies and exposes lazy resource accessors. |
| [Resources](resources.md) | One read resource per API area: `Sales`, `Offers`, `Transactions`, `Balances`, `Returns`, `Shipments`, `Facilities`, `Seller`. |
| [`Sonnenglas\Takealot\Pagination\Page`](resources.md#pagination) | A single page of a collection response (`items`, `continuationToken`, `count`, `hasMore()`). |
| [DTOs](dtos.md) | Readonly response objects hydrated from the API (`Sale`, plus the shapes for the other resources). |
| [Enums](enums.md) | String-backed enums for constrained API values (`Region`, `OfferStatus`, `TransactionType`, …). |
| [Exceptions](exceptions.md) | Exception hierarchy rooted at `Sonnenglas\Takealot\Exceptions\TakealotException`. |

## Architecture

```
                    ┌────────────────────────────────────┐
                    │   Sonnenglas\Takealot\Client       │
                    │  (constructor wires PSR deps,      │
                    │   exposes lazy resource accessors) │
                    └───────────────┬────────────────────┘
                                    │ sales(), offers(), transactions(),
                                    │ balances(), returns(), shipments(),
                                    │ facilities(), seller()
                                    ▼
                    ┌────────────────────────────────────┐
                    │        Resources\* (BaseResource)  │
                    │  list()/iterate() for collections, │
                    │  get()/getById()/… for single items│
                    └───────────────┬────────────────────┘
                                    │ returns Page<Dto> or a Dto
                                    ▼
                    ┌────────────────────────────────────┐
                    │       Http\HttpClient              │  ← internal, not public API
                    │  X-API-Key auth, JSON decode,      │
                    │  error→exception mapping,          │
                    │  429 retry honouring Retry-After   │
                    └───────────────┬────────────────────┘
                                    │ PSR-18
                                    ▼
                    ┌────────────────────────────────────┐
                    │     Takealot Marketplace API       │
                    │ marketplace-api.takealot.com/v1    │
                    └────────────────────────────────────┘
```

- `Client` is the only class your application instantiates directly.
- Resources are accessed through `$client->sales()`, `$client->offers()`, etc.
  They are lazily created and memoised — the same instance is returned across
  calls.
- `HttpClient`, `QueryBuilder`, `UsleepSleeper`, and the `HydratesFromArray`
  trait are internal implementation details. They are not part of the public API
  surface and may change between minor versions. The `Sleeper` interface is the
  one internal type you may legitimately implement (to skip retry delays in
  tests).

## Conventions

- **Collection resources** expose `list(array $params): Page` and
  `iterate(array $params): Generator`. `list()` returns one
  [`Page`](resources.md#pagination); `iterate()` lazily walks every page,
  following the `continuation_token`.
- **Single-item resources** expose `get()` (for the always-present singletons:
  balances, seller, facilities) or `getById()` / `getBySku()` /
  `getByBarcode()` for lookups. `get()` returns the DTO directly; the lookups
  return the DTO or `null` when the item does not exist (the underlying
  [`NotFoundException`](exceptions.md#notfoundexception) on a 404 is caught for
  you).
- **Query parameters** are passed as a plain associative array. Array values
  (e.g. `fields`, `transaction_type__in`) are serialised as repeated keys
  (`fields=a&fields=b`); booleans become `true`/`false`; `null` values are
  omitted.
- **Response DTOs** are `final readonly` and built via a static
  `fromArray(array $data): self` factory that validates field types and throws
  [`ApiException`](exceptions.md#apiexception) on a malformed payload.

## Reading order

1. [`Client`](client.md) — how the SDK is bootstrapped.
2. [Resources](resources.md) — the operations you call, and the `Page` object.
3. [DTOs](dtos.md) — the response shapes the resources return.
4. [Enums](enums.md) — the constrained values used in those shapes and filters.
5. [Exceptions](exceptions.md) — what can go wrong and how to recognise it.

For step-by-step task guides, see the
[documentation index](../README.md).
