# Pagination

The Takealot Marketplace API paginates collection endpoints with a
**continuation token**, not page numbers or offsets. This guide explains how the
SDK models that, and shows the two ways to consume a paged result set.

## Why continuation tokens

When a collection response cannot fit the whole result set, the API includes a
`continuation_token` in the body. You send that token back to fetch the next
page. When the end of the collection is reached, the token is omitted — that
absence is how you know you are done.

Two consequences shape the API design:

1. **A continuation token overrides every other parameter.** When you send
   `continuation_token`, the API ignores any filters, `fields`, `limit`, etc.
   sent alongside it. You must carry your filters only on the *first* request.
2. **No count while paging.** The `count` field is returned only when you ask
   for `include_count=true` **and** you are not sending a continuation token.

## The `Page` object

Every collection method (`list()`) returns a
[`Sonnenglas\Takealot\Pagination\Page`](../api/resources.md#pagination):

```php
$page = $client->sales()->list(['limit' => 50]);

$page->items;             // list<Sale> — the rows on this page
$page->continuationToken; // string|null — token for the next page, or null on the last page
$page->count;             // int|null — total matches (only with include_count=true, no token)
$page->hasMore();         // bool — shorthand for $page->continuationToken !== null
```

`Page` is a `final readonly` generic (`Page<T>`); for `$client->sales()->list()`
it is a `Page<Sale>`, so `$page->items[0]` is statically a `Sale`.

The SDK normalises the API's empty-string token to `null`, so you can rely on a
strict `!== null` check (or just `hasMore()`).

## Option 1 — `iterate()` (recommended)

For most use cases you do not want to manage tokens at all. Every collection
resource exposes `iterate()`, a lazy `Generator` that walks every page and
yields one item at a time:

```php
foreach ($client->sales()->iterate(['order_date__gte' => '2026-06-01']) as $sale) {
    // Handle each Sale. The SDK fetches the next page automatically
    // when the current one is exhausted.
    process($sale);
}
```

Why prefer it:

- **No token bookkeeping.** It strips any `continuation_token` you pass, makes
  the first request with your filters, then follows the token until the API
  stops returning one.
- **Constant memory.** It holds at most one page in memory at a time — ideal for
  importing months of sales or the full transaction ledger.
- **Composable.** Because it is a `Generator`, it plays well with
  `iterator_to_array()`, `LimitIterator`, and lazy pipelines.

Take just the first N items without fetching everything:

```php
use LimitIterator;

$firstHundred = new LimitIterator(
    $client->sales()->iterate(['order_date__gte' => '2026-06-01']),
    0,
    100,
);

foreach ($firstHundred as $sale) {
    // At most 100 items; only as many pages as needed are fetched.
}
```

> **Tune the page size with `limit`.** `iterate()` still respects the `limit`
> you pass (subject to each endpoint's maximum). A larger `limit` means fewer
> round-trips. For sales that is up to `100`; for offers and shipments up to
> `1000`.

## Option 2 — manual paging with `list()`

When you need explicit control — checkpointing progress, persisting the token to
resume later, or interleaving pages with other work — drive `list()` yourself.

The key rule: **send your filters on the first call, then send the token
alone.**

```php
$params = [
    'order_date__gte' => '2026-06-01',
    'order_date__lte' => '2026-06-30',
    'limit'           => 100,
];

do {
    $page = $client->sales()->list($params);

    foreach ($page->items as $sale) {
        process($sale);
    }

    // Subsequent requests carry ONLY the token — filters would be ignored.
    $params = ['continuation_token' => $page->continuationToken];
} while ($page->hasMore());
```

### Resuming later from a persisted token

Because the token is just a string, you can store it and resume in a later
process (a cron run, a queue job):

```php
// First run: start fresh, persist the token if there's more.
$page = $client->sales()->list(['order_date__gte' => '2026-06-01', 'limit' => 100]);
process_all($page->items);

if ($page->hasMore()) {
    $store->put('takealot:sales:cursor', $page->continuationToken);
}

// Later run: resume from the stored token.
$cursor = $store->get('takealot:sales:cursor');
if ($cursor !== null) {
    $page = $client->sales()->list(['continuation_token' => $cursor]);
    process_all($page->items);
    // ...repeat, updating or clearing the stored cursor...
}
```

> Tokens are opaque and may expire. Treat a `ValidationException` on a stored
> token as "cursor no longer valid" and restart from your filters.

## Getting a total count

To display "X of Y" or size a progress bar, request `include_count=true` on the
first (token-free) page:

```php
$page = $client->returns()->list([
    'return_date__gte' => '2026-01-01',
    'include_count'    => true,
]);

echo "Total returns: " . ($page->count ?? 'unknown') . "\n";
```

`count` is `null` on any page fetched with a continuation token, and `null` if
you did not request it. Counting can cost the API an extra query, so request it
only when you need it.

## Which resources paginate?

Collections paginate and expose `list()` + `iterate()`:

- `Sales`, `Offers`, `Transactions`, `Returns`, `Shipments`.

Single-object endpoints do not paginate; they return the object directly:

- `$client->balances()->get()`, `$client->seller()->get()`,
  `$client->facilities()->enabledRegions()`,
  and single-item lookups like `$client->offers()->getById($id)` or
  `$client->returns()->getById($id)`.

## Next steps

- [Error handling](error-handling.md) — handling an expired or invalid token.
- [Rate limiting & retries](rate-limiting.md) — large imports and 429.
- [Resources API reference](../api/resources.md) — every `list()` / `iterate()`
  signature and the supported filters.
