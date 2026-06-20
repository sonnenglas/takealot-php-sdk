<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Dto;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\LeadtimeDetail;
use Sonnenglas\Takealot\Dto\Seller;
use Sonnenglas\Takealot\Dto\SellerVacation;
use Sonnenglas\Takealot\Dto\SellerWarehouse;
use Sonnenglas\Takealot\Enums\Region;

final class SellerTest extends TestCase
{
    #[Test]
    public function it_maps_all_scalar_fields(): void
    {
        $dto = Seller::fromArray($this->fullRow());

        $this->assertSame(12345, $dto->sellerId);
        $this->assertSame('Tech Gadgets Store', $dto->displayName);
        $this->assertSame('Tech Gadgets (Pty) Ltd', $dto->legalName);
        $this->assertSame('https://seller-logos.takealot.com/12345/logo.png', $dto->logo);
        $this->assertTrue($dto->leadtimeEnabled);
        $this->assertTrue($dto->termsAccepted);
        $this->assertFalse($dto->onVacation);
        $this->assertSame(54321, $dto->accountOwnerAccountId);
        $this->assertSame(54322, $dto->mainContactAccountId);
        $this->assertTrue($dto->disableListingEnabled);
        $this->assertFalse($dto->usedGoodsEnabled);
        $this->assertTrue($dto->disbursementEnabled);
        $this->assertFalse($dto->debitOrderEnabled);
        $this->assertFalse($dto->dropShipEnabled);
        $this->assertFalse($dto->debitOrderExempt);
        $this->assertFalse($dto->barcodeExempt);
        $this->assertTrue($dto->accountVerified);
        $this->assertFalse($dto->forceRegistrationExempt);
        $this->assertSame('standard', $dto->directReturnProcedure);
        $this->assertSame(1, $dto->sellerStatusId);
        $this->assertSame('2023-06-15', $dto->dateAdded);
        $this->assertSame('2023-06-15', $dto->dateTermsAccepted);
        $this->assertTrue($dto->registrationComplete);
        $this->assertFalse($dto->onboardingExempt);
        $this->assertFalse($dto->replenishmentDisabled);
        $this->assertFalse($dto->isInternational);
        $this->assertTrue($dto->isVatRegistered);
        $this->assertSame('123e4567-e89b-12d3-a456-426614174000', $dto->uuid);
    }

    #[Test]
    public function it_hydrates_nested_arrays(): void
    {
        $dto = Seller::fromArray($this->fullRow());

        $this->assertSame(['ZA', 'NA'], $dto->countries);

        $this->assertCount(1, $dto->warehouses);
        $this->assertInstanceOf(SellerWarehouse::class, $dto->warehouses[0]);
        $this->assertSame(Region::Cpt, $dto->warehouses[0]->region);

        $this->assertCount(1, $dto->vacations);
        $this->assertInstanceOf(SellerVacation::class, $dto->vacations[0]);
        $this->assertSame(5678, $dto->vacations[0]->vacationId);

        $this->assertCount(1, $dto->leadtimeDetails);
        $this->assertInstanceOf(LeadtimeDetail::class, $dto->leadtimeDetails[0]);
        $this->assertSame(3, $dto->leadtimeDetails[0]->minDays);
        $this->assertSame(7, $dto->leadtimeDetails[0]->maxDays);
    }

    #[Test]
    public function it_discards_non_string_country_entries(): void
    {
        $dto = Seller::fromArray([
            'countries' => ['ZA', 123, null, 'NA'],
        ]);

        $this->assertSame(['ZA', 'NA'], $dto->countries);
    }

    #[Test]
    public function it_defaults_everything_when_empty(): void
    {
        $dto = Seller::fromArray([]);

        $this->assertNull($dto->sellerId);
        $this->assertNull($dto->displayName);
        $this->assertSame([], $dto->countries);
        $this->assertSame([], $dto->warehouses);
        $this->assertSame([], $dto->vacations);
        $this->assertSame([], $dto->leadtimeDetails);
    }

    /**
     * @return array<string, mixed>
     */
    private function fullRow(): array
    {
        return [
            'seller_id' => 12345,
            'display_name' => 'Tech Gadgets Store',
            'legal_name' => 'Tech Gadgets (Pty) Ltd',
            'logo' => 'https://seller-logos.takealot.com/12345/logo.png',
            'leadtime_enabled' => true,
            'terms_accepted' => true,
            'on_vacation' => false,
            'account_owner_account_id' => 54321,
            'main_contact_account_id' => 54322,
            'disable_listing_enabled' => true,
            'used_goods_enabled' => false,
            'disbursement_enabled' => true,
            'debit_order_enabled' => false,
            'drop_ship_enabled' => false,
            'debit_order_exempt' => false,
            'barcode_exempt' => false,
            'account_verified' => true,
            'force_registration_exempt' => false,
            'direct_return_procedure' => 'standard',
            'seller_status_id' => 1,
            'date_added' => '2023-06-15',
            'date_terms_accepted' => '2023-06-15',
            'registration_complete' => true,
            'onboarding_exempt' => false,
            'replenishment_disabled' => false,
            'is_international' => false,
            'is_vat_registered' => true,
            'uuid' => '123e4567-e89b-12d3-a456-426614174000',
            'countries' => ['ZA', 'NA'],
            'leadtime_details' => [
                ['min_days' => 3, 'max_days' => 7],
            ],
            'warehouses' => [
                ['seller_warehouse_id' => 1234, 'name' => 'Main DC', 'region' => 'CPT'],
            ],
            'vacations' => [
                ['vacation_id' => 5678, 'enabled' => true],
            ],
        ];
    }
}
