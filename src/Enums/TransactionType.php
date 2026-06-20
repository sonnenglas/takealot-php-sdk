<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Enums;

/**
 * The type of a financial ledger transaction.
 *
 * Each value is prefixed with its category — `charge`, `payment`, `reversal`,
 * `disbursement` or `funding-repayment` — which {@see self::category()} exposes.
 */
enum TransactionType: string
{
    case ChargeSubscriptionFee = 'charge-subscription-fee';
    case ChargeFulfilmentFee = 'charge-fulfilment-fee';
    case ChargeStorageFee = 'charge-storage-fee';
    case ChargeSuccessFee = 'charge-success-fee';
    case ReversalSuccessFee = 'reversal-success-fee';
    case PaymentCustomerOrder = 'payment-customer-order';
    case ReversalCustomerOrder = 'reversal-customer-order';
    case DisbursementDisbursement = 'disbursement-disbursement';
    case ReversalDisbursement = 'reversal-disbursement';
    case PaymentEftPayment = 'payment-eft-payment';
    case ChargeManual = 'charge-manual';
    case DisbursementManual = 'disbursement-manual';
    case ReversalManual = 'reversal-manual';
    case PaymentManual = 'payment-manual';
    case PaymentDebitOrder = 'payment-debit-order';
    case ReversalDebitOrder = 'reversal-debit-order';
    case PaymentStorageFeeRebate = 'payment-storage-fee-rebate';
    case ReversalStorageFeeRebateReversal = 'reversal-storage-fee-rebate-reversal';
    case ChargeOrderCancellationPenalty = 'charge-order-cancellation-penalty';
    case ChargeCourierCollectionFee = 'charge-courier-collection-fee';
    case ChargeRemovalOrder = 'charge-removal-order';
    case ChargeStockTransferFee = 'charge-stock-transfer-fee';
    case ChargeAdCreditPurchase = 'charge-ad-credit-purchase';
    case ReversalFulfilmentFee = 'reversal-fulfilment-fee';
    case ReversalCourierCollectionFee = 'reversal-courier-collection-fee';
    case ReversalRemovalOrderFeeReversal = 'reversal-removal-order-fee-reversal';
    case PaymentStockLossPayment = 'payment-stock-loss-payment';
    case ReversalStockLossReversal = 'reversal-stock-loss-reversal';
    case ChargeStockLossSuccessFee = 'charge-stock-loss-success-fee';
    case ReversalStockLossSuccessFeeReversal = 'reversal-stock-loss-success-fee-reversal';
    case ChargeStockLossFulfilmentFee = 'charge-stock-loss-fulfilment-fee';
    case ReversalStockLossFulfilmentFeeReversal = 'reversal-stock-loss-fulfilment-fee-reversal';
    case PaymentReturnDisputePayment = 'payment-return-dispute-payment';
    case ChargeRemovalOrderFee = 'charge-removal-order-fee';
    case ChargeTakealotRemovalOrderFee = 'charge-takealot-removal-order-fee';
    case ChargeReturnsRemovalOrderFee = 'charge-returns-removal-order-fee';
    case FundingRepaymentFundingRepaymentSellerCapital = 'funding-repayment-funding-repayment-seller-capital';

    /**
     * The transaction category, derived from the value prefix: one of
     * `charge`, `payment`, `reversal`, `disbursement`, `funding-repayment`.
     */
    public function category(): string
    {
        return match (true) {
            str_starts_with($this->value, 'funding-repayment') => 'funding-repayment',
            str_starts_with($this->value, 'charge') => 'charge',
            str_starts_with($this->value, 'payment') => 'payment',
            str_starts_with($this->value, 'reversal') => 'reversal',
            str_starts_with($this->value, 'disbursement') => 'disbursement',
            default => 'unknown',
        };
    }

    public function isCharge(): bool
    {
        return $this->category() === 'charge';
    }

    public function isPayment(): bool
    {
        return $this->category() === 'payment';
    }

    public function isReversal(): bool
    {
        return $this->category() === 'reversal';
    }

    public function isDisbursement(): bool
    {
        return $this->category() === 'disbursement';
    }
}
