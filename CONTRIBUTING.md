# Contributing to takealot-php-sdk

Thanks for taking the time to contribute. This document describes how the
codebase is organised, the standards we hold ourselves to, and the workflow we
use to ship changes.

## Code of conduct

Be respectful, be patient, and assume good intent. We aim for a welcoming and
professional environment for contributors of all backgrounds and experience
levels. Disagreements about technical direction are healthy — personal attacks
are not.

## Setting up a development environment

```bash
git clone https://github.com/sonnenglas/takealot-php-sdk.git
cd takealot-php-sdk
composer install
composer check          # PHPStan level 9 + full test suite
```

A green `composer check` is the bar every PR must clear locally before opening
a review.

## What's in scope

This SDK is a **read-only** client for the Takealot Marketplace API. It wraps
the seller-facing `GET` endpoints (sales, offers, transactions, balances,
returns, shipments, facilities, seller info).

Write endpoints — `POST /offers`, `PATCH /offers/{id}`, `POST /offers/batch` —
are intentionally **out of scope**. PRs that add offer mutation will be asked
to justify the change against the read-only design goal; in most cases the
answer is to call those endpoints directly rather than expand the SDK. Every
endpoint we add is one we commit to maintaining, so we are conservative about
growth.

## Branching

- Cut feature branches from `master`.
- Use descriptive branch names: `feat/transactions-resource`,
  `fix/retry-after-parsing`, `docs/pagination-guide`.
- Keep branches small and focused — one concept per PR. Multi-concern PRs will
  be asked to split.

## Coding standards

- **PHPStan level 9** — `composer phpstan` must pass with zero errors. Use
  `@phpstan-ignore-line` only with an accompanying explanatory comment.
- **All tests must pass** — `composer test`. New behaviour requires new tests.
- **PHP-CS-Fixer** — run `composer cs-fix` before committing.
- **`final readonly` for DTOs.** Every DTO under `src/Dto/` is `final readonly`
  — follow the pattern, and hydrate via a static `fromArray()` factory using
  the strict helpers in `Dto\Concerns\HydratesFromArray`.
- **`final` where extension is not part of the contract.** DTOs, enums,
  `HttpClient`, `QueryBuilder`, and the leaf exceptions are `final`. `Client`,
  `Resources\*`, and `BaseResource` are intentionally **not** `final` so
  consumers can mock them in tests; `TakealotException` is `abstract`.
- **`strict_types=1`** at the top of every file.
- **Explicit return types** on every method and function.
- **Constructor property promotion** for all DTOs and most services.
- **Map new HTTP error shapes, don't swallow them.** Error handling lives in
  `HttpClient::decodeResponse()` / `extractMessage()`. If Takealot introduces a
  new error envelope, extend those rather than catching broadly at the call
  site.

## Adding a new resource

The `Sales` resource is the reference implementation. To add another collection
resource (e.g. `Transactions`):

1. Add a `final readonly` DTO under `src/Dto/` with a `fromArray()` factory.
2. Add any string-backed `enum`s the payload uses under `src/Enums/`.
3. Create the resource class under `src/Resources/` extending `BaseResource`.
   Use `$this->http->get()`, `$this->items()`, `$this->continuationToken()`,
   and `$this->count()` exactly as `Sales` does.
   - Collections expose `list(array $params): Page` and
     `iterate(array $params): Generator`.
   - Singletons (balances, seller, facilities) expose `get()` and return the
     DTO directly. By-id / by-sku / by-barcode lookups return a **nullable**
     DTO, catching `NotFoundException` and returning `null` on a 404 (see how
     `Offers::getById()` does it).
4. Add a lazy, memoised accessor on `Client` (mirroring `Client::sales()`).
5. Write tests under `tests/Unit/Resources/` driving a `php-http/mock-client`.
6. Document it in `docs/api/resources.md` and the README supported-endpoints
   table, and add a CHANGELOG entry.

## Test-first workflow (TDD)

The codebase was built test-first and we keep it that way:

1. **Write the failing test.** Cover the new behaviour, run `composer test`,
   watch it fail.
2. **Implement the minimum to make it pass.**
3. **Refactor on green**, with the test as a safety net.
4. **Run `composer check`.** PHPStan level 9 and the full suite must stay green.

For bugfixes, the failing test that demonstrates the bug should be the **first
commit** in your PR. This keeps the history honest about what was broken.

Tests must never hit the live Takealot API. Use `php-http/mock-client` for the
HTTP layer and the `Sleeper` interface to skip retry delays — never depend on a
network connection or a real API key in CI.

## Commit messages

Use the imperative mood — "Add transactions resource", not "Added" or "Adds".
Keep the subject line under 72 characters; wrap the body at 80 columns.

```
Add Transactions resource and TransactionType enum (#7)

Wraps GET /transactions with list()/iterate(), hydrating a Transaction DTO.
Follows the established Sales pattern; 429 retry and pagination are inherited
from BaseResource/HttpClient.
```

## Pull request process

1. Open a PR against `master`. Fill in the PR template.
2. Ensure CI is green — PHPStan level 9, PHPUnit, PHP-CS-Fixer.
3. Update [`CHANGELOG.md`](CHANGELOG.md) under `## [Unreleased]`.
4. Update the relevant docs under `docs/` if you changed observable behaviour.
5. A maintainer will review. Expect at least one round of feedback on
   non-trivial changes.

Small, focused PRs are reviewed and merged faster than large ones. If a PR
grows beyond ~400 lines of diff (excluding tests and fixtures), consider
splitting it.

## Reporting bugs

Open an issue on GitHub. Include:

- PHP version (`php -v`)
- SDK version (`composer show sonnenglas/takealot-php-sdk`)
- PSR-18 client and version
- A minimal reproduction (the smaller the better)
- The full stack trace, **with the API key redacted**

Security vulnerabilities should **not** be reported as public issues — see
[SECURITY.md](SECURITY.md) for the responsible-disclosure process.

## License

By contributing, you agree that your contributions will be licensed under the
[MIT License](LICENSE).
