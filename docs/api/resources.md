# Resources

```php
namespace Sonnenglas\Takealot\Resources;
```

Resources are the objects you call to read data. Obtain each through its
accessor on the [`Client`](client.md) — e.g. `$client->sales()` — never
construct them directly (their constructor takes the internal `HttpClient`).

All resources extend `BaseResource` and share two patterns:

- **Collection resources** (`Sales`, `Offers`, `Transactions`, `Returns`,
  `Shipments`) expose `list()` and `iterate()`.
- **Single-item resources / lookups** (`Balances`, `Seller`, `Facilities`, and
  the by-id/by-sku/by-barcode lookups) return a DTO directly. The by-id /
  by-sku / by-barcode lookups return `null` when the item does not exist (the
  underlying 404 is caught for you) and take no `fields` / `expands` arguments.

Query parameters are passed as a plain associative array. Array values are sent
as repeated query keys (`fields=a&fields=b`), booleans become `true`/`false`,
and `null` values are dropped. Refer to the
[Marketplace API docs](https://marketplace-api.takealot.com/v1/docs) for the
authoritative list of filters per endpoint; the most useful are summarised
below.

---

## Pagination

```php
namespace Sonnenglas\Takealot\Pagination;

/**
 * @template T
 */
final readonly class Page
```

Returned by every collection `list()` call.

### Properties

| Property | Type | Description |
|----------|------|-------------|
| `$items` | `list<T>` | The items on this page. For `Sales::list()`, a `list<Sale>`. |
| `$continuationToken` | `?string` | Token to fetch the next page, or `null` on the last page. The API's empty-string token is normalised to `null`. |
| `$count` | `?int` | Total number of items matching the query. Only set when `include_count=true` was requested **and** no continuation token was supplied; otherwise `null`. |

### Methods

#### `hasMore(): bool`

Returns `true` when `$continuationToken !== null` — i.e. there is at least one
more page.

```php
$page = $client->sales()->list(['limit' => 50, 'include_count' => true]);

count($page->items);       // up to 50
$page->count;              // total matches, or null
$page->continuationToken;  // string|null
$page->hasMore();          // bool
```

See the [pagination guide](../guides/pagination.md) for manual paging vs
`iterate()`.

---

## Sales

```php
class Sales extends BaseResource
```

Wraps `GET /sales`. A *sale* is a single item sold to a customer (one order
line). Grouping sales by `orderId` reconstructs a full customer order.

### `list(array $params = []): Page`

Fetch a single page of sales.

**Signature:**

```php
/**
 * @param array<string, scalar|array<int, scalar>|null> $params
 *
 * @return Page<Sale>
 */
public function list(array $params = []): Page
```

**Common parameters:**

| Key | Type | Description |
|-----|------|-------------|
| `order_id` | `int` | Filter to a single customer order. |
| `order_date__gte` / `order_date__lte` | `string` (`YYYY-MM-DD`) | Inclusive order-date range, in SAST. |
| `stock_source_region` | `string` | Region the stock was sourced from (`CPT`, `JHB`, `DBN`; case-insensitive). |
| `limit` | `int` | Items per page, `1–100`. Default `20`. |
| `fields` | `list<string>` | Return only these fields. |
| `include_count` | `bool` | Include the total `count` (token-free pages only). |
| `continuation_token` | `string` | Fetch the next page (ignores all other params). |

**Returns:** `Page<Sale>` — see [`Sale`](dtos.md#sale).

**Throws:** [`ValidationException`](exceptions.md#validationexception),
[`AuthenticationException`](exceptions.md#authenticationexception),
[`RateLimitException`](exceptions.md#ratelimitexception),
[`ApiException`](exceptions.md#apiexception). See [error handling](../guides/error-handling.md).

**Example:**

```php
$page = $client->sales()->list([
    'order_date__gte' => '2026-06-01',
    'order_date__lte' => '2026-06-30',
    'stock_source_region' => 'JHB',
    'limit'           => 100,
    'include_count'   => true,
]);

foreach ($page->items as $sale) {
    echo "{$sale->sku}: {$sale->quantity} @ R{$sale->sellingPrice}\n";
}
```

### `iterate(array $params = []): Generator`

Lazily iterate every sale matching the query, transparently following
continuation tokens across pages.

**Signature:**

```php
/**
 * @param array<string, scalar|array<int, scalar>|null> $params
 *
 * @return Generator<int, Sale>
 */
public function iterate(array $params = []): Generator
```

Any `continuation_token` you pass is ignored — `iterate()` manages paging
itself, sending your filters on the first request and then following the token.

**Example:**

```php
foreach ($client->sales()->iterate(['order_date__gte' => '2026-06-01']) as $sale) {
    $importer->store($sale);
}
```

---

## Offers

```php
class Offers extends BaseResource
```

Wraps the offers endpoints. An *offer* is one of your products listed for sale,
identified by `offer_id`, and tied to a TSIN and a SKU. By default, offer
responses do **not** include stock; request it with `expands`.

### `list(array $params = []): Page`

`GET /offers`. Returns a `Page<Offer>`.

**Common parameters:**

| Key | Type | Description |
|-----|------|-------------|
| `offer_id` | `int` | A single offer id. |
| `offer_id__in` | `list<int>` | Several offer ids. |
| `offer_id__gt` / `offer_id__lt` | `int` | Offer-id range. |
| `sku` | `string` | Filter by SKU. |
| `barcode` | `string` | Filter by barcode. |
| `status` | `string` | `buyable`, `not_buyable`, `disabled_by_seller`, `disabled_by_takealot` (see [`OfferStatus`](enums.md#offerstatus)). |
| `fields` | `list<string>` | Return only these fields. |
| `expands` | `list<string>` | Include related data: `seller_warehouse_stock`, `takealot_warehouse_stock`, `offer_charges`, `replenishment_blocks`. |
| `order_by` | `string` | `offer_id` or `-offer_id`. |
| `limit` | `int` | `1–1000`. Default `100`. |
| `include_count` | `bool` | Include the total `count`. |
| `continuation_token` | `string` | Next page. |

**Example — stock for buyable offers:**

```php
$page = $client->offers()->list([
    'status'  => 'buyable',
    'expands' => ['takealot_warehouse_stock'],
    'fields'  => ['offer_id', 'sku', 'title', 'selling_price'],
    'limit'   => 200,
]);

foreach ($page->items as $offer) {
    foreach ($offer->takealotWarehouseStock as $regionStock) {
        echo "{$offer->sku} @ {$regionStock->region?->value}: {$regionStock->quantityAvailable}\n";
    }
}
```

### `iterate(array $params = []): Generator`

`GET /offers`, walking every page. Returns `Generator<int, Offer>`.

### `getById(int $offerId): ?Offer`

`GET /offers/{offer_id}`. Returns one [`Offer`](dtos.md#offer), or `null` when
no offer with that id exists (HTTP 404 is caught internally).

```php
$offer = $client->offers()->getById(123456);

if ($offer === null) {
    // no such offer
}
```

### `getBySku(string $sku): ?Offer`

`GET /offers/by_sku/{sku}`. Returns one `Offer`, or `null` when not found. The
SKU is URL-encoded for you.

```php
$offer = $client->offers()->getBySku('GLAS-CLASSIC-250');
```

### `getByBarcode(string $barcode): ?Offer`

`GET /offers/by_barcode/{barcode}`. Returns one `Offer`, or `null` when not
found.

---

## Transactions

```php
class Transactions extends BaseResource
```

Wraps `GET /transactions` — your financial ledger. Transactions are returned
most-recent first (descending `transaction_id`).

### `list(array $params = []): Page`

Returns a `Page<Transaction>`.

**Common parameters:**

| Key | Type | Description |
|-----|------|-------------|
| `transaction_type__in` | `list<string>` | Filter to these types (see [`TransactionType`](enums.md#transactiontype)). |
| `created_at__gte` / `created_at__lte` | `string` (date-time) | Inclusive range. Default: the last 30 days. **Maximum span 180 days.** Must not be in the future. |
| `fields` | `list<string>` | Return only these fields. |
| `expands` | `list<string>` | `references` — include order/offer/return references. |
| `limit` | `int` | `1–100`. Default `20`. |
| `include_count` | `bool` | Include the total `count`. |
| `continuation_token` | `string` | Next page. |

**Example — settlement charges for a month:**

```php
$page = $client->transactions()->list([
    'transaction_type__in' => ['charge-success-fee', 'charge-fulfilment-fee'],
    'created_at__gte'      => '2026-06-01T00:00:00+02:00',
    'created_at__lte'      => '2026-06-30T23:59:59+02:00',
    'expands'             => ['references'],
    'limit'               => 100,
]);

foreach ($page->items as $tx) {
    echo "{$tx->transactionType->value}: R{$tx->amountInclVat}\n";
}
```

### `iterate(array $params = []): Generator`

Walks every page. Returns `Generator<int, Transaction>`. For ranges longer than
180 days, call it once per 180-day window.

---

## Balances

```php
class Balances extends BaseResource
```

Wraps `GET /balances` — your disbursement information. A single object, so the
accessor exposes `get()`, not `list()`.

### `get(): DisbursementInformation`

**Signature:**

```php
public function get(): DisbursementInformation
```

**Returns:** [`DisbursementInformation`](dtos.md#disbursementinformation). The
rand figures live on its nested, nullable `$balances` property (`current`,
`available`, `heldBack`).

**Example:**

```php
$balances = $client->balances()->get()->balances;

printf("Available for payout: R%.2f\n", $balances?->available ?? 0.0);
printf("Held back:            R%.2f\n", $balances?->heldBack ?? 0.0);
```

---

## Returns

```php
class Returns extends BaseResource
```

Wraps the returns endpoints. A *seller return* is a product a customer returned,
with its reason and outcome.

### `list(array $params = []): Page`

`GET /returns`. Returns a `Page<SellerReturn>`.

**Common parameters:**

| Key | Type | Description |
|-----|------|-------------|
| `order_id` | `int` | Filter by order. |
| `return_reference_number` | `string` | The original customer return reference (RRN). |
| `sku` | `string` | Filter by SKU. |
| `return_reason__in` | `list<string>` | See [`ReturnReason`](enums.md#returnreason). |
| `outcome__in` | `list<string>` | See [`ReturnOutcomeStatus`](enums.md#returnoutcomestatus). |
| `return_region__in` | `list<string>` | `CPT` / `JHB` / `DBN` (case-insensitive). |
| `return_date__gte` / `return_date__lte` | `string` (`YYYY-MM-DD`) | Inclusive range. |
| `fields` | `list<string>` | Return only these fields. |
| `expands` | `list<string>` | `outcomes`, `transactions`. |
| `order_by` | `string` | `return_date` or `-return_date`. |
| `limit` | `int` | `1–100`. Default `10`. |
| `include_count` | `bool` | Include the total `count`. |
| `continuation_token` | `string` | Next page. |

**Example — defective returns this quarter:**

```php
$page = $client->returns()->list([
    'return_reason__in' => ['defective_or_damaged'],
    'return_date__gte'  => '2026-04-01',
    'expands'           => ['outcomes'],
]);
```

### `iterate(array $params = []): Generator`

Walks every page. Returns `Generator<int, SellerReturn>`.

### `getById(int $returnId): ?SellerReturn`

`GET /returns/{return_id}`. Returns one
[`SellerReturn`](dtos.md#sellerreturn), or `null` when not found.

```php
$return = $client->returns()->getById(12345);
```

---

## Shipments

```php
class Shipments extends BaseResource
```

Wraps the shipments endpoints. A *shipment* is a collection of items you send to
a Takealot warehouse (replenishment, customer-order fulfilment, or mixed).

### `list(array $params = []): Page`

`GET /shipments`. Returns a `Page<Shipment>`.

**Common parameters:**

| Key | Type | Description |
|-----|------|-------------|
| `shipment_id` | `int` | A single shipment id. |
| `shipment_id__in` | `list<int>` | Several ids. |
| `shipment_id__gt` / `shipment_id__lt` | `int` | Id range. |
| `shipment_type__in` | `list<string>` | See [`ShipmentType`](enums.md#shipmenttype). |
| `shipped` | `bool` | Filter by shipped status. |
| `cancelled` | `bool` | Filter by cancelled status. |
| `fields` | `list<string>` | Return only these fields. |
| `expands` | `list<string>` | `shipment_items`. |
| `order_by` | `string` | `shipment_id` or `-shipment_id` (default `-shipment_id`). |
| `limit` | `int` | `1–1000`. Default `100`. |
| `include_count` | `bool` | Include the total `count`. |
| `continuation_token` | `string` | Next page. |

**Example — open replenishment shipments:**

```php
$page = $client->shipments()->list([
    'shipment_type__in' => ['replenishment'],
    'shipped'           => false,
    'expands'           => ['shipment_items'],
]);
```

### `iterate(array $params = []): Generator`

Walks every page. Returns `Generator<int, Shipment>`.

### `getById(int $shipmentId): ?Shipment`

`GET /shipments/{shipment_id}`. Returns one
[`Shipment`](dtos.md#shipment), or `null` when not found.

---

## Facilities

```php
class Facilities extends BaseResource
```

Wraps `GET /facilities/get_enabled_regions`.

### `enabledRegions(): EnabledRegions`

**Signature:**

```php
public function enabledRegions(): EnabledRegions
```

**Returns:** [`EnabledRegions`](dtos.md#enabledregions) — the region codes and
ids enabled for facilities.

```php
$regions = $client->facilities()->enabledRegions();

foreach ($regions->regions as $region) {
    echo "{$region->code} (id {$region->id})\n";   // e.g. CPT (id 1)
}
```

---

## Seller

```php
class Seller extends BaseResource
```

Wraps `GET /seller` — information about the authenticated seller account. The
resource class is `SellerResource` (so it does not collide with the `Seller`
DTO); reach it via `$client->seller()`.

### `get(array $params = []): Seller`

**Signature:**

```php
/**
 * @param array<string, scalar|array<int, scalar>|null> $params
 */
public function get(array $params = []): Seller
```

`$params` accepts `fields` and `expands` (`warehouses`, `leadtime_details`,
`vacations`, `countries`).

**Returns:** [`Seller`](dtos.md#seller).

```php
$seller = $client->seller()->get(['expands' => ['warehouses']]);

echo "{$seller->displayName} (id {$seller->sellerId})\n";
echo $seller->onVacation ? "Currently on vacation\n" : "Trading\n";
```

---

## See also

- [DTOs](dtos.md) — the objects every method returns.
- [Enums](enums.md) — the constrained values used in filters and DTO fields.
- [Exceptions](exceptions.md) — what each method can throw.
- [Pagination guide](../guides/pagination.md) — `list()` vs `iterate()`.
