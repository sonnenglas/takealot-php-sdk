# sonnenglas/takealot-php-sdk Documentation

Framework-agnostic, read-only PHP SDK for the
[Takealot Marketplace API](https://marketplace-api.takealot.com/v1). This
documentation covers everything from a five-minute quickstart through a full
API reference for every public class, method, DTO, enum, and exception in the
SDK.

The SDK wraps the seller-facing `GET` endpoints — sales, offers, transactions,
balances, returns, shipments, facilities, and account info — with typed
responses, continuation-token pagination, and automatic 429 retry handling.

---

## Getting started

- [Installation](guides/installation.md) — Composer requirements, PSR-18 client
  choice, verifying the install.
- [Quickstart](guides/quickstart.md) — Construct the client, list sales, read
  your balance.

## Guides

End-to-end walkthroughs of common workflows. Each guide is self-contained and
can be read independently.

- [Pagination](guides/pagination.md) — `Page`, `continuation_token`, and the
  lazy `iterate()` generator.
- [Error handling](guides/error-handling.md) — the exception hierarchy in
  practice: which exception means what, which to retry, what to log.
- [Rate limiting & retries](guides/rate-limiting.md) — how automatic 429 retry
  works, how to tune `maxRetries`, and how to make retries instant in tests.
- [Laravel integration](guides/laravel-integration.md) — config, a service
  container binding, and a scheduled sync command.

## API reference

Authoritative reference for every public symbol. Every documented signature
matches `src/` 1:1.

- [Overview](api/README.md) — Class index and architecture.
- [`Sonnenglas\Takealot\Client`](api/client.md) — Top-level entry point.
- [Resources](api/resources.md) — One section per resource (`Sales`, `Offers`,
  `Transactions`, `Balances`, `Returns`, `Shipments`, `Facilities`, `Seller`)
  with method signatures and examples, plus the `Page` pagination object.
- [DTOs](api/dtos.md) — The readonly response data objects.
- [Enums](api/enums.md) — The string-backed enums for constrained API values.
- [Exceptions](api/exceptions.md) — The exception hierarchy and HTTP mapping.

## Examples

Runnable code samples live under [`examples/`](../examples/) in the repository
root — listing sales, iterating with continuation tokens, reading balances,
flagging low stock from offers, importing transactions, and listing returns.

## Resources

- [Takealot Marketplace API documentation](https://marketplace-api.takealot.com/v1/docs)
  — the official reference for the underlying HTTP API.
- [Takealot Seller Portal](https://seller.takealot.com/) — generate your API
  key under **Settings → API Access**.
- [GitHub issues](https://github.com/sonnenglas/takealot-php-sdk/issues) — bug
  reports and feature requests for this SDK.

---

## What's covered

This SDK targets the **read** surface of the Takealot Marketplace API at
`https://marketplace-api.takealot.com/v1`:

| Resource | Endpoint(s) |
|----------|-------------|
| Sales | `GET /sales` |
| Offers | `GET /offers`, `GET /offers/{id}`, `GET /offers/by_sku/{sku}`, `GET /offers/by_barcode/{barcode}` |
| Transactions | `GET /transactions` |
| Balances | `GET /balances` |
| Returns | `GET /returns`, `GET /returns/{id}` |
| Shipments | `GET /shipments`, `GET /shipments/{id}` |
| Facilities | `GET /facilities/get_enabled_regions` |
| Seller | `GET /seller` |

## What's not covered

The SDK is **read-only**. It does not wrap the Marketplace API's offer-mutation
endpoints (`POST /offers`, `PATCH /offers/{id}`, `POST /offers/batch`). If you
need to create, update, or disable offers, call those endpoints directly.

It also does not implement persistence, deduplication, or scheduling — those
decisions belong to your application. See the
[Laravel integration guide](guides/laravel-integration.md) for one recommended
pattern.
