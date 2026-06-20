# Data Transfer Objects

> Every response in the SDK is modelled as a `final readonly` PHP class under `Sonnenglas\Takealot\Dto\`.

## Conventions

- **Readonly.** Every DTO is `final readonly`; its properties are set once in the
  constructor and never mutated.
- **`fromArray()` hydration.** DTOs are built through a static
  `fromArray(array $data): self` factory that maps the API's `snake_case` JSON
  keys onto `camelCase` PHP properties.
- **Strict validation.** Hydration uses the helpers in
  `Dto\Concerns\HydratesFromArray`. A required field that is missing or of the
  wrong type throws [`ApiException`](exceptions.md#apiexception), with the raw
  payload preserved on `$responseBody` — malformed upstream data fails loudly
  rather than producing a half-populated object. Integer JSON values are
  accepted where a `float` is expected (the API serialises `5.0` as `5`).
- **Nullability.** Fields the API may omit are typed nullable (`?T`) and default
  to `null`. Array fields default to an empty array when absent. Outside of
  `Sale`, most scalar fields are nullable, because the API's `fields` parameter
  lets you request a subset.
- **Amounts.** `sellingPrice`, `rrp`, and similar price fields are integers in
  **whole South African Rand** (the API's convention for offers and sales). Fee
  and balance fields are decimal `float` rand amounts.
- **Enum fields are forgiving.** Where a field is backed by an
  [enum](enums.md), it is hydrated with `Enum::tryFrom()` and is `null` if the
  API sends a value the enum does not (yet) cover. For accounting-sensitive
  fields the DTO also keeps the raw string in a companion `*Raw` property
  (`transactionTypeRaw`, `returnReasonRaw`, `statusRaw`) so a new API value is
  never silently lost.

The `Sale` DTO is fully specced below as the reference shape. The remaining DTOs
follow the identical pattern; their fields mirror the corresponding
[Marketplace API schemas](https://marketplace-api.takealot.com/v1/docs), with
`snake_case` keys becoming `camelCase` properties.

---

## Sale

```php
namespace Sonnenglas\Takealot\Dto;

final readonly class Sale
```

A single item sold to a customer (one order line). Returned by
[`Sales::list()` / `iterate()`](resources.md#sales).

### Constructor / properties

```php
public function __construct(
    public int $orderItemId,
    public int $orderId,
    public string $orderDate,
    public string $saleStatus,
    public int $offerId,
    public int $tsinId,
    public string $sku,
    public int $sellingPrice,
    public int $quantity,
    public ?float $successFee = null,
    public ?float $fulfillmentFee = null,
    public ?float $courierCollectionFee = null,
    public ?float $totalFees = null,
    public ?float $stockTransferFee = null,
    public ?string $salesRegion = null,
    public ?string $stockSourceRegion = null,
)
```

| Property | Type | JSON key | Description |
|----------|------|----------|-------------|
| `$orderItemId` | `int` | `order_item_id` | Unique id of this order line. Use as a stable key for idempotent imports. |
| `$orderId` | `int` | `order_id` | The customer order id. Group sales by this to rebuild an order. |
| `$orderDate` | `string` | `order_date` | ISO-8601 timestamp the order was placed. |
| `$saleStatus` | `string` | `sale_status` | Free-text status, e.g. `"Preparing for Customer"`, `"Shipped"`. |
| `$offerId` | `int` | `offer_id` | The offer sold. |
| `$tsinId` | `int` | `tsin_id` | Takealot Standard Item Number. |
| `$sku` | `string` | `sku` | Your SKU for the offer. |
| `$sellingPrice` | `int` | `selling_price` | Unit selling price in whole ZAR. |
| `$quantity` | `int` | `quantity` | Units sold on this line. |
| `$successFee` | `?float` | `success_fee` | Success fee. |
| `$fulfillmentFee` | `?float` | `fulfillment_fee` | Fulfilment fee. |
| `$courierCollectionFee` | `?float` | `courier_collection_fee` | Courier collection fee. |
| `$totalFees` | `?float` | `total_fees` | Sum of the fees for this sale. |
| `$stockTransferFee` | `?float` | `stock_transfer_fee` | Inter-region stock transfer fee. |
| `$salesRegion` | `?string` | `sales_region` | Region the sale occurred in (`CPT` / `JHB` / `DBN`). |
| `$stockSourceRegion` | `?string` | `stock_source_region` | Region the stock was sourced from. |

### `fromArray(array $data): self`

Validates that the required scalar fields are present and correctly typed, and
that any present fee/region field has the expected type. Throws `ApiException`
on a mismatch.

```php
use Sonnenglas\Takealot\Dto\Sale;

$sale = Sale::fromArray([
    'order_item_id' => 12345678,
    'order_id'      => 9876543,
    'order_date'    => '2026-06-15T14:30:00+02:00',
    'sale_status'   => 'Shipped',
    'offer_id'      => 123456,
    'tsin_id'       => 23456789,
    'sku'           => 'GLAS-CLASSIC-250',
    'selling_price' => 345,
    'quantity'      => 2,
    'total_fees'    => 15.75,
    'sales_region'  => 'JHB',
]);

echo $sale->orderId;       // 9876543
echo $sale->sellingPrice;  // 345 (whole ZAR)
```

---

## Offer

> Returned by [`Offers`](resources.md#offers).

`offerId` is the only always-present field; every other field is nullable so the
`fields` parameter can return a subset. Key fields (mirroring the API's `Offer`
schema): `offerId`, `tsinId`, `sku`, `barcode`, `productLabel`, `sellingPrice`
(whole ZAR), `rrp`, `status` (`?`[`OfferStatus`](enums.md#offerstatus)),
`title`, `discountPercentage`, `minimumLeadtimeDays`, `createdAt`, `updatedAt`,
`productlineId`, plus performance metrics (`pageViews30Days`,
`conversionPercentage30Days`, `quantityReturned30Days`, `listingQuality`, …) and
physical dimensions (`widthCm`, `lengthCm`, `heightCm`, `weightGrams`,
`isConveyable`).

Stock and charges are only populated when requested via `expands`:

| Property | Expand | Element shape |
|----------|--------|---------------|
| `$sellerWarehouseStock` | `seller_warehouse_stock` | `sellerWarehouseId`, `quantityAvailable`. |
| `$takealotWarehouseStock` | `takealot_warehouse_stock` | `region` (see [`Region`](enums.md#region)), `quantityAvailable`, `stockOnWay`, `stockInReceiving`, `stock30DaysCover`, `quantitySold30Days`. |
| `$offerCharges` | `offer_charges` | `orderType`, `estimatedSuccessFee`, `estimatedFulfilmentFee`, `productCost`, `estimatedShippingCost`, `otherCosts`. |
| `$replenishmentBlocks` | `replenishment_blocks` | `region`, `isReplenBlocked`, `replenBlockMaxQty`, `replenBlockReason`. Populated only for explicit full blocks. |

Single-offer lookups (`getById`, `getBySku`, `getByBarcode`) take no `expands`
argument and return `null` when the offer is not found. To get stock, request it
via `expands` on `list()` / `iterate()`:

```php
foreach ($client->offers()->iterate(['expands' => ['takealot_warehouse_stock']]) as $offer) {
    foreach ($offer->takealotWarehouseStock as $stock) {
        echo "{$offer->sku} @ {$stock->region?->value}: {$stock->quantityAvailable} available\n";
    }
}
```

---

## Transaction

> Returned by [`Transactions`](resources.md#transactions).

| Property | Type | Description |
|----------|------|-------------|
| `$transactionId` | `int` | Unique transaction id. |
| `$transactionType` | `?`[`TransactionType`](enums.md#transactiontype) | The ledger entry type; `null` if the API sends an unmapped value. |
| `$transactionTypeRaw` | `?string` | The raw `transaction_type` string, always preserved even when `$transactionType` is `null`. |
| `$amountInclVat` | `?float` | Total amount including VAT (ZAR). |
| `$vatMultiplier` | `?float` | Multiplier to derive the VAT portion (e.g. `0.15`). |
| `$createdAt` | `?string` | ISO-8601 timestamp. |
| `$references` | `?TransactionReference` | Present when expanded with `references`. |

A `TransactionReference` carries the context for the entry: `orderItemId`,
`orderId`, `offerId`, `itemQuantity`, `rule`, `manualReference`,
`returnReferenceNumber`, `purchaseOrderNumber`, `removalOrderItemId`.

```php
foreach ($client->transactions()->iterate(['expands' => ['references']]) as $tx) {
    if ($tx->transactionType?->isCharge()) {
        echo "Charge R{$tx->amountInclVat} ({$tx->transactionTypeRaw})\n";
    }
}
```

---

## DisbursementInformation

> Returned by [`Balances::get()`](resources.md#balances).

| Property | Type | Description |
|----------|------|-------------|
| `$balances` | `?Balances` | The balance breakdown, mirroring the API's nested `balances` object. `null` if absent. |

The nested `Balances` DTO carries the rand figures:

| Property | Type | Description |
|----------|------|-------------|
| `$current` | `?float` | Current total balance (ZAR). |
| `$available` | `?float` | Amount available for disbursement. |
| `$heldBack` | `?float` | Amount held back, not yet available. |

```php
$balances = $client->balances()->get()->balances;

printf("R%.2f of R%.2f available\n", $balances?->available ?? 0.0, $balances?->current ?? 0.0);
```

---

## SellerReturn

> Returned by [`Returns`](resources.md#returns).

| Property | Type | Description |
|----------|------|-------------|
| `$sellerReturnId` | `int` | Unique seller-return id. |
| `$orderId` | `int` | The customer order. |
| `$offerId` | `int` | The returned offer. |
| `$tsinId` | `int` | Takealot Standard Item Number. |
| `$returnReferenceNumber` | `?string` | Original customer return reference (RRN). |
| `$sku` | `?string` | Your SKU. |
| `$returnRegion` | `?`[`Region`](enums.md#region) | Region the return was processed in. |
| `$quantity` | `?int` | Units returned. |
| `$returnDate` | `?string` | Date the return concluded (`YYYY-MM-DD`). |
| `$returnReason` | `?`[`ReturnReason`](enums.md#returnreason) | Why the customer returned it (`null` if unmapped). |
| `$returnReasonRaw` | `?string` | Raw `return_reason`, always preserved. |
| `$customerComment` | `?string` | Optional customer note. |
| `$outcomes` | `list<ReturnOutcome>` | Present when expanded with `outcomes`. |
| `$transactions` | `list<ReturnTransaction>` | Present when expanded with `transactions`. |

A `ReturnOutcome` has `outcomeId`, `status` (`?`[`ReturnOutcomeStatus`](enums.md#returnoutcomestatus)),
and `statusRaw`. A `ReturnTransaction` has `transactionType`
(`?`[`TransactionType`](enums.md#transactiontype)), `transactionTypeRaw`, and
`amountInclVat`.

---

## Shipment

> Returned by [`Shipments`](resources.md#shipments).

| Property | Type | Description |
|----------|------|-------------|
| `$shipmentId` | `int` | Unique shipment id. |
| `$reference` | `?string` | User/auto reference, e.g. `PO-2987543-07/12/2025-JHB-1`. |
| `$destinationRegion` | `?`[`Region`](enums.md#region) | Destination region. |
| `$shipmentType` | `?`[`ShipmentType`](enums.md#shipmenttype) | Customer order / replenishment / mixed. |
| `$purchaseOrderState` | `?`[`PurchaseOrderState`](enums.md#purchaseorderstate) | Inbound lifecycle state. |
| `$purchaseOrderNumber` | `?int` | Associated PO number. |
| `$shipped` / `$cancelled` / `$archived` | `?bool` | Status flags. |
| `$dueDate` | `?string` | Expected delivery date (`YYYY-MM-DD`). |
| `$createdAt` | `?string` | When the shipment was created. |
| `$dueDateLastModified` / `$dateUnloaded` | `?string` | Lifecycle timestamps. |
| `$destinationFacilityId` | `?int` | Destination facility. |
| `$trackingInfo` | `?string` | Carrier / tracking details. |
| `$shipmentItems` | `list<ShipmentItem>` | Present when expanded with `shipment_items`. |

A `ShipmentItem` has `shipmentItemId`, `offerId`, `shipmentItemType`
(`?`[`ShipmentType`](enums.md#shipmenttype)), `quantityRequired`,
`quantitySending`, `purchaseOrderQuantityReceived`,
`purchaseOrderQuantityDamaged`, `dueDate`, `cancelled`, `createdAt`,
`dueDateLastModified`.

---

## EnabledRegions

> Returned by [`Facilities::enabledRegions()`](resources.md#facilities).

| Property | Type | Description |
|----------|------|-------------|
| `$regions` | `list<EnabledRegion>` | Each `EnabledRegion` has `id` (`?int`) and `code` (`?string`, e.g. `CPT`). |

```php
foreach ($client->facilities()->enabledRegions()->regions as $region) {
    echo "{$region->code} (id {$region->id})\n";
}
```

---

## Seller

> Returned by [`SellerResource::get()`](resources.md#seller) (i.e.
> `$client->seller()->get()`). The DTO is named `Seller`; the resource that
> returns it is `SellerResource`, to avoid a name clash.

Mirrors the API's `Seller` schema; most fields are nullable so the `fields`
parameter can return a subset. Frequently used: `sellerId`, `displayName`,
`legalName`, `logo`, `uuid`, `leadtimeEnabled`, `onVacation`, `accountVerified`,
`isVatRegistered`, `isInternational`, `dateAdded`.

Expandable collections (via `expands`):

| Property | Expand | Element shape |
|----------|--------|---------------|
| `$warehouses` | `warehouses` | `SellerWarehouse`: `sellerWarehouseId`, `name`, address fields, `region` (`?Region`), `country`. |
| `$leadtimeDetails` | `leadtime_details` | `LeadtimeDetail`: `minDays`, `maxDays`. |
| `$vacations` | `vacations` | `SellerVacation`: `vacationId`, `dateStart`, `dateEnd`, `enabled`. |
| `$countries` | `countries` | Country codes (`list<string>`). |

```php
$seller = $client->seller()->get(['expands' => ['warehouses', 'vacations']]);

echo "{$seller->displayName} (#{$seller->sellerId})\n";
```

## See also

- [Resources](resources.md) — the methods that return these DTOs.
- [Enums](enums.md) — the typed values used in DTO fields.
- [Exceptions](exceptions.md) — what `fromArray()` throws on a malformed payload.
