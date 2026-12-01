<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api;

use App\Modules\Pricing\Api\Dto\CustomerOptionPrice;
use App\Modules\Pricing\Api\Dto\VariantPrice;
use App\Shared\Domain\Money\Currency;

/**
 * Veřejná vstupní fasáda modulu Pricing.
 *
 * Ostatní moduly používají tuto hranici místo interních tříd Pricing.
 */
final readonly class PricingFacade
{
    public function __construct(
        private VariantPriceReader $variantPriceReader,
        private CustomerOptionPriceReader $customerOptionPriceReader,
    ) {}

    /**
     * Vrátí cenu varianty v přesně požadované měně.
     *
     * Kurzový přepočet se neprovádí; chybějící cena je null.
     */
    public function findVariantPrice(int $productVariantId, Currency $currency): ?VariantPrice
    {
        return $this->variantPriceReader->findPrice($productVariantId, $currency);
    }

    /**
     * Vrátí cenový rozdíl zvolené hodnoty v přesně požadované měně.
     *
     * Daňovou třídu poskytuje hodnota volby; režim netto/brutto konkrétní cena.
     */
    public function findCustomerOptionPrice(int $productOptionValueId, Currency $currency): ?CustomerOptionPrice
    {
        return $this->customerOptionPriceReader->findPrice($productOptionValueId, $currency);
    }
}
