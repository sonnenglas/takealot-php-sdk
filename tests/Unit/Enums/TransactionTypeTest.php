<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Enums;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Enums\TransactionType;

final class TransactionTypeTest extends TestCase
{
    #[Test]
    public function it_derives_category_from_the_value_prefix(): void
    {
        $this->assertSame('charge', TransactionType::ChargeSuccessFee->category());
        $this->assertSame('payment', TransactionType::PaymentCustomerOrder->category());
        $this->assertSame('reversal', TransactionType::ReversalDisbursement->category());
        $this->assertSame('disbursement', TransactionType::DisbursementDisbursement->category());
        $this->assertSame(
            'funding-repayment',
            TransactionType::FundingRepaymentFundingRepaymentSellerCapital->category(),
        );
    }

    #[Test]
    public function it_identifies_charges(): void
    {
        $this->assertTrue(TransactionType::ChargeFulfilmentFee->isCharge());
        $this->assertFalse(TransactionType::PaymentCustomerOrder->isCharge());
        $this->assertFalse(TransactionType::ReversalSuccessFee->isCharge());
    }

    #[Test]
    public function it_identifies_payments(): void
    {
        $this->assertTrue(TransactionType::PaymentEftPayment->isPayment());
        $this->assertFalse(TransactionType::ChargeStorageFee->isPayment());
        $this->assertFalse(TransactionType::DisbursementManual->isPayment());
    }

    #[Test]
    public function it_identifies_reversals(): void
    {
        $this->assertTrue(TransactionType::ReversalCustomerOrder->isReversal());
        $this->assertFalse(TransactionType::ChargeManual->isReversal());
        $this->assertFalse(TransactionType::PaymentManual->isReversal());
    }

    #[Test]
    public function it_identifies_disbursements(): void
    {
        $this->assertTrue(TransactionType::DisbursementDisbursement->isDisbursement());
        $this->assertTrue(TransactionType::DisbursementManual->isDisbursement());
        $this->assertFalse(TransactionType::ReversalDisbursement->isDisbursement());
        $this->assertFalse(TransactionType::PaymentCustomerOrder->isDisbursement());
    }

    #[Test]
    public function it_does_not_misclassify_funding_repayment_as_a_charge_or_payment(): void
    {
        $type = TransactionType::FundingRepaymentFundingRepaymentSellerCapital;

        $this->assertFalse($type->isCharge());
        $this->assertFalse($type->isPayment());
        $this->assertFalse($type->isReversal());
        $this->assertFalse($type->isDisbursement());
    }

    #[Test]
    public function try_from_returns_null_for_unknown_future_values(): void
    {
        $this->assertNull(TransactionType::tryFrom('charge-some-future-fee'));
    }
}
