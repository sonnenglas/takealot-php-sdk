# Security Policy

`sonnenglas/takealot-php-sdk` carries a Takealot Seller API key with full
read access to your marketplace account — sales, settlement balances, and
customer order data. We take security reports seriously and aim to resolve
confirmed vulnerabilities promptly.

## Supported versions

| Version  | Supported           |
|----------|---------------------|
| `1.0.x`  | Yes                 |
| `< 1.0`  | No — please upgrade |

Only the latest minor release line on the current major receives security
fixes. We recommend pinning to `^1.0` and tracking releases.

## Reporting a vulnerability

**Please do not report security issues through public GitHub issues, pull
requests, or discussions.**

There are two private channels for reporting vulnerabilities:

1. **GitHub Security Advisories** (preferred). Open a private advisory at
   <https://github.com/sonnenglas/takealot-php-sdk/security/advisories/new>.
   This gives us a private fork to coordinate the fix, draft a CVE, and credit
   you.
2. **Email** to <security@sonnenglas.net>. Encrypt with PGP if you can; if you
   need a key, request it in your initial email.

When reporting, please include:

- A description of the issue and its impact.
- Steps to reproduce, including SDK version and PHP version.
- A proof-of-concept where feasible.
- Your suggested remediation, if you have one.

## Response time

We aim to:

- **Acknowledge** your report within **3 business days**.
- **Confirm or dismiss** the issue within **7 business days**.
- **Release a fix** for confirmed high-severity issues as quickly as possible —
  typically within 14 days, faster for actively exploited issues.

These are best-effort targets and not contractual guarantees.

## Coordinated disclosure

We follow coordinated disclosure. After a fix is released, we will publish a
GitHub Security Advisory describing the issue, affected versions, and the
fixed release. Reporters who wish to be credited will be named in the advisory.

Please do not publicly disclose the vulnerability until the advisory is
published.

## Handling your API key

Your Takealot API key is a bearer credential: anyone who holds it can read
everything in your seller account. Treat it like a password.

- **Never commit the key.** Keep it in an environment variable
  (`TAKEALOT_API_KEY`) or a secrets manager, and load it through config — not
  as a string literal in source. The SDK reads it only from the value you pass
  to the `Client` constructor.
- **Never log the key.** Do not `var_dump`/`print_r` the `Client`, and do not
  dump the outgoing PSR-7 request — its `X-API-Key` header carries the secret.
- **Rotate on exposure.** If a key leaks (a commit, a log, a screenshot),
  generate a new one in the Takealot Seller Portal immediately. Generating a
  new key deactivates the previous one, so an accidentally exposed key can be
  revoked simply by issuing its replacement.
- **Use a dedicated key for CI/test runs** where possible, and never the
  production key in shared CI logs.

If you discover a leaked SONNENGLAS key in this repository's history, please
report it through the private channels above.

## What this SDK protects against

The SDK ships with a number of defensive measures. Understanding them helps
both when integrating and when reviewing reports.

### Transport-error sanitization

PSR-18 client implementations sometimes embed the full outgoing request —
including the `X-API-Key` header — in their exception messages. `HttpClient`
wraps every `ClientExceptionInterface` it sees in a `TransportException` and
**discards the inner message**, keeping only the exception class name. The
original exception is still attached via `getPrevious()`, so callers that
explicitly want to inspect it can, but no log line written by accident will
leak the API key.

### Defensive payload limits

| Limit                       | Value      | Defined in                                              |
|-----------------------------|------------|---------------------------------------------------------|
| Response body max size      | 8 MiB      | `Sonnenglas\Takealot\Http\HttpClient::MAX_RESPONSE_BYTES` |
| JSON decode depth           | 64         | `Sonnenglas\Takealot\Http\HttpClient`                   |
| Retry wait cap (per attempt)| 60 s       | `Sonnenglas\Takealot\Http\HttpClient`                   |

Anything exceeding the size or depth limits fails fast with an `ApiException`
rather than consuming unbounded memory.

### Strict response hydration

Response DTOs are built through `fromArray()` factories that validate the type
of every field (`Dto\Concerns\HydratesFromArray`). A field with the wrong type
throws `ApiException` immediately rather than producing a half-populated object
that fails confusingly later.

## Out of scope

The following are **not** considered vulnerabilities for the purposes of this
policy:

- Findings against unsupported versions (see the table above).
- Issues in Takealot's API itself — please report those to Takealot directly.
- Vulnerabilities in transitive dependencies (Guzzle, php-http/discovery, etc.)
  unless they are exploitable specifically because of how this SDK uses them.
- Committing your own API key to your own repository — rotate it and configure
  your secret store; that is an integration mistake, not an SDK flaw.
