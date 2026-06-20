<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto;

use Sonnenglas\Takealot\Dto\Concerns\HydratesFromArray;

/**
 * Information about a seller on the Takealot marketplace, including account
 * details, settings and associated resources (warehouses, vacations and
 * leadtime configuration).
 */
final readonly class Seller
{
    use HydratesFromArray;

    /**
     * @param list<string> $countries
     * @param list<SellerWarehouse> $warehouses
     * @param list<SellerVacation> $vacations
     * @param list<LeadtimeDetail> $leadtimeDetails
     */
    public function __construct(
        public ?int $sellerId = null,
        public ?string $displayName = null,
        public ?string $legalName = null,
        public ?string $logo = null,
        public ?bool $leadtimeEnabled = null,
        public ?bool $termsAccepted = null,
        public ?bool $onVacation = null,
        public ?int $accountOwnerAccountId = null,
        public ?int $mainContactAccountId = null,
        public ?bool $disableListingEnabled = null,
        public ?bool $usedGoodsEnabled = null,
        public ?bool $disbursementEnabled = null,
        public ?bool $debitOrderEnabled = null,
        public ?bool $dropShipEnabled = null,
        public ?bool $debitOrderExempt = null,
        public ?bool $barcodeExempt = null,
        public ?bool $accountVerified = null,
        public ?bool $forceRegistrationExempt = null,
        public ?string $directReturnProcedure = null,
        public ?int $sellerStatusId = null,
        public ?string $dateAdded = null,
        public ?string $dateTermsAccepted = null,
        public ?bool $registrationComplete = null,
        public ?bool $onboardingExempt = null,
        public ?bool $replenishmentDisabled = null,
        public ?bool $isInternational = null,
        public ?bool $isVatRegistered = null,
        public ?string $uuid = null,
        public array $countries = [],
        public array $warehouses = [],
        public array $vacations = [],
        public array $leadtimeDetails = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            sellerId: self::optionalInt($data, 'seller_id'),
            displayName: self::optionalString($data, 'display_name'),
            legalName: self::optionalString($data, 'legal_name'),
            logo: self::optionalString($data, 'logo'),
            leadtimeEnabled: self::optionalBool($data, 'leadtime_enabled'),
            termsAccepted: self::optionalBool($data, 'terms_accepted'),
            onVacation: self::optionalBool($data, 'on_vacation'),
            accountOwnerAccountId: self::optionalInt($data, 'account_owner_account_id'),
            mainContactAccountId: self::optionalInt($data, 'main_contact_account_id'),
            disableListingEnabled: self::optionalBool($data, 'disable_listing_enabled'),
            usedGoodsEnabled: self::optionalBool($data, 'used_goods_enabled'),
            disbursementEnabled: self::optionalBool($data, 'disbursement_enabled'),
            debitOrderEnabled: self::optionalBool($data, 'debit_order_enabled'),
            dropShipEnabled: self::optionalBool($data, 'drop_ship_enabled'),
            debitOrderExempt: self::optionalBool($data, 'debit_order_exempt'),
            barcodeExempt: self::optionalBool($data, 'barcode_exempt'),
            accountVerified: self::optionalBool($data, 'account_verified'),
            forceRegistrationExempt: self::optionalBool($data, 'force_registration_exempt'),
            directReturnProcedure: self::optionalString($data, 'direct_return_procedure'),
            sellerStatusId: self::optionalInt($data, 'seller_status_id'),
            dateAdded: self::optionalString($data, 'date_added'),
            dateTermsAccepted: self::optionalString($data, 'date_terms_accepted'),
            registrationComplete: self::optionalBool($data, 'registration_complete'),
            onboardingExempt: self::optionalBool($data, 'onboarding_exempt'),
            replenishmentDisabled: self::optionalBool($data, 'replenishment_disabled'),
            isInternational: self::optionalBool($data, 'is_international'),
            isVatRegistered: self::optionalBool($data, 'is_vat_registered'),
            uuid: self::optionalString($data, 'uuid'),
            countries: self::stringList($data, 'countries'),
            warehouses: array_map(
                static fn (array $r): SellerWarehouse => SellerWarehouse::fromArray($r),
                self::listOfArrays($data, 'warehouses'),
            ),
            vacations: array_map(
                static fn (array $r): SellerVacation => SellerVacation::fromArray($r),
                self::listOfArrays($data, 'vacations'),
            ),
            leadtimeDetails: array_map(
                static fn (array $r): LeadtimeDetail => LeadtimeDetail::fromArray($r),
                self::listOfArrays($data, 'leadtime_details'),
            ),
        );
    }

    /**
     * Reads a plain array of strings, silently discarding any non-string entries
     * so a malformed item never corrupts the typed list.
     *
     * @param array<string, mixed> $data
     *
     * @return list<string>
     */
    private static function stringList(array $data, string $key): array
    {
        $value = $data[$key] ?? null;
        if (! is_array($value)) {
            return [];
        }

        $list = [];
        foreach ($value as $item) {
            if (is_string($item)) {
                $list[] = $item;
            }
        }

        return $list;
    }
}
