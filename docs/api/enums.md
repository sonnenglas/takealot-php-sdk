# Enums

> Constrained API values are modelled as backed `string` enums under `Sonnenglas\Takealot\Enums\`.

Each enum's backing value is the exact string the API uses, so you can compare
against `$enum->value`, build it from a raw string with `Enum::tryFrom($value)`,
and pass `$enum->value` straight into a query filter.

```php
use Sonnenglas\Takealot\Enums\Region;

Region::Jhb->value;            // 'JHB'
Region::tryFrom('CPT');        // Region::Cpt
Region::tryFrom('xxx');        // null

$client->offers()->list(['status' => OfferStatus::Buyable->value]);
```

---

## Region

```php
enum Region: string
```

Takealot region codes — the geographic areas where Takealot operates warehouses
and fulfilment centres.

| Case | Value | Region |
|------|-------|--------|
| `Region::Cpt` | `'CPT'` | Cape Town |
| `Region::Jhb` | `'JHB'` | Johannesburg |
| `Region::Dbn` | `'DBN'` | Durban |

> Several query filters (`stock_source_region`, `return_region__in`) accept both
> upper- and lower-case codes. Sending `Region::Jhb->value` (`'JHB'`) is always
> accepted.

---

## OfferStatus

```php
enum OfferStatus: string
```

The buyability status of an offer.

| Case | Value | Meaning |
|------|-------|---------|
| `OfferStatus::Buyable` | `'buyable'` | Available for purchase. |
| `OfferStatus::NotBuyable` | `'not_buyable'` | Not available for purchase. |
| `OfferStatus::DisabledBySeller` | `'disabled_by_seller'` | You disabled it. |
| `OfferStatus::DisabledByTakealot` | `'disabled_by_takealot'` | Takealot disabled it. |

```php
$page = $client->offers()->list(['status' => OfferStatus::Buyable->value]);
```

---

## TransactionType

```php
enum TransactionType: string
```

The type of a financial ledger entry. Every value is prefixed with its
**category** — `charge`, `payment`, `reversal`, `disbursement`, or
`funding-repayment`.

### Helper methods

| Method | Returns | Description |
|--------|---------|-------------|
| `category(): string` | `string` | The category prefix: `'charge'`, `'payment'`, `'reversal'`, `'disbursement'`, `'funding-repayment'`, or `'unknown'`. |
| `isCharge(): bool` | `bool` | `category() === 'charge'`. |
| `isPayment(): bool` | `bool` | `category() === 'payment'`. |
| `isReversal(): bool` | `bool` | `category() === 'reversal'`. |
| `isDisbursement(): bool` | `bool` | `category() === 'disbursement'`. |

```php
$type = TransactionType::ChargeSuccessFee;

$type->value;          // 'charge-success-fee'
$type->category();     // 'charge'
$type->isCharge();     // true
$type->isPayment();    // false
```

### Cases

A representative selection (the enum covers every type the API documents):

| Case | Value | Category |
|------|-------|----------|
| `ChargeSubscriptionFee` | `'charge-subscription-fee'` | charge |
| `ChargeFulfilmentFee` | `'charge-fulfilment-fee'` | charge |
| `ChargeStorageFee` | `'charge-storage-fee'` | charge |
| `ChargeSuccessFee` | `'charge-success-fee'` | charge |
| `ChargeCourierCollectionFee` | `'charge-courier-collection-fee'` | charge |
| `ChargeStockTransferFee` | `'charge-stock-transfer-fee'` | charge |
| `ChargeOrderCancellationPenalty` | `'charge-order-cancellation-penalty'` | charge |
| `PaymentCustomerOrder` | `'payment-customer-order'` | payment |
| `PaymentEftPayment` | `'payment-eft-payment'` | payment |
| `PaymentStorageFeeRebate` | `'payment-storage-fee-rebate'` | payment |
| `ReversalSuccessFee` | `'reversal-success-fee'` | reversal |
| `ReversalCustomerOrder` | `'reversal-customer-order'` | reversal |
| `ReversalFulfilmentFee` | `'reversal-fulfilment-fee'` | reversal |
| `DisbursementDisbursement` | `'disbursement-disbursement'` | disbursement |
| `DisbursementManual` | `'disbursement-manual'` | disbursement |
| `FundingRepaymentFundingRepaymentSellerCapital` | `'funding-repayment-funding-repayment-seller-capital'` | funding-repayment |

> The full set also covers manual entries, debit orders, stock-loss
> payments/charges/reversals, return-dispute payments, removal-order fees, and
> ad-credit purchases. Use `TransactionType::tryFrom($value)` to map any raw
> value the API sends.

```php
$total = 0.0;
foreach ($client->transactions()->iterate() as $tx) {
    if ($tx->transactionType->isPayment()) {
        $total += $tx->amountInclVat;
    }
}
echo "Payments to me: R{$total}\n";
```

---

## ShipmentType

```php
enum ShipmentType: string
```

Whether a shipment (or shipment item) is for customer orders, replenishment of
warehouse stock, or a combination.

| Case | Value |
|------|-------|
| `ShipmentType::CustomerOrder` | `'customer_order'` |
| `ShipmentType::Replenishment` | `'replenishment'` |
| `ShipmentType::Mixed` | `'mixed'` |

---

## PurchaseOrderState

```php
enum PurchaseOrderState: string
```

The state of a purchase order in the inbound shipment lifecycle — how far along
receiving the stock at the warehouse is.

| Case | Value |
|------|-------|
| `PurchaseOrderState::Shipped` | `'shipped'` |
| `PurchaseOrderState::Receiving` | `'receiving'` |
| `PurchaseOrderState::PartiallyReceived` | `'partially_received'` |
| `PurchaseOrderState::ReceivedFullQuantity` | `'received_full_quantity'` |
| `PurchaseOrderState::ClosedPartiallyReceived` | `'closed_partially_received'` |
| `PurchaseOrderState::Cancelled` | `'cancelled'` |
| `PurchaseOrderState::Unloaded` | `'unloaded'` |

---

## ReturnReason

```php
enum ReturnReason: string
```

The reason a customer gave for returning an item.

| Case | Value |
|------|-------|
| `ReturnReason::ChangedMyMind` | `'changed_my_mind'` |
| `ReturnReason::CustomerCancellation` | `'customer_cancellation'` |
| `ReturnReason::DefectiveOrDamaged` | `'defective_or_damaged'` |
| `ReturnReason::Exception` | `'exception'` |
| `ReturnReason::ExchangeForADifferentSizeColour` | `'exchange_for_a_different_size_colour'` |
| `ReturnReason::FailedDelivery` | `'failed_delivery'` |
| `ReturnReason::NotWhatIOrdered` | `'not_what_i_ordered'` |

```php
$page = $client->returns()->list([
    'return_reason__in' => [
        ReturnReason::DefectiveOrDamaged->value,
        ReturnReason::NotWhatIOrdered->value,
    ],
]);
```

---

## ReturnOutcomeStatus

```php
enum ReturnOutcomeStatus: string
```

The state of a returned unit in the return-processing workflow. A `*_stock`
outcome means the unit re-enters sellable inventory; a `*_removal_order` outcome
routes it to a removal order instead.

| Case | Value |
|------|-------|
| `ReturnOutcomeStatus::PendingRemovalOrder` | `'pending_removal_order'` |
| `ReturnOutcomeStatus::RemovalOrder` | `'removal_order'` |
| `ReturnOutcomeStatus::PendingSellableStock` | `'pending_sellable_stock'` |
| `ReturnOutcomeStatus::SellableStock` | `'sellable_stock'` |

## See also

- [DTOs](dtos.md) — the response objects that carry these typed values.
- [Resources](resources.md) — the filters that accept enum values.
