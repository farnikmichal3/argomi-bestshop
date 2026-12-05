<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api;

use App\Modules\Pricing\Api\Dto\CustomerOptionPrice;
use App\Modules\Pricing\Api\Dto\ConfiguredUnitPrice;
use App\Modules\Pricing\Api\Dto\VariantPrice;
use App\Modules\Market\Api\Dto\MarketContext;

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
        private ConfiguredUnitPriceCalculator $configuredUnitPriceCalculator,
    ) {}

    /**
     * Vrátí cenu varianty v explicitním tržním a měnovém kontextu.
     *
     * Kurzový přepočet se neprovádí; chybějící cena je null.
     */
    public function findVariantPrice(int $productVariantId, MarketContext $marketContext): ?VariantPrice
    {
        return $this->variantPriceReader->findPrice($productVariantId, $marketContext);
    }

    /**
     * Vrátí cenový rozdíl zvolené hodnoty v přesně požadované měně.
     *
     * Vrací pouze cenový rozdíl a informaci, zda je částka včetně daně.
     * Daňovou klasifikaci hodnoty volby poskytuje veřejné API Catalog.
     */
    public function findCustomerOptionPrice(int $productOptionValueId, MarketContext $marketContext): ?CustomerOptionPrice
    {
        return $this->customerOptionPriceReader->findPrice($productOptionValueId, $marketContext);
    }
    /**
     * Vypočítá jednotkovou cenu varianty včetně všech vybraných příplatků/slev.
     * Null znamená, že chybí základní cena nebo cena některé vybrané hodnoty.
     *
     * @param list<int> $productOptionValueIds
     */
    public function calculateConfiguredUnitPrice(
        int $productVariantId,
        array $productOptionValueIds,
        MarketContext $marketContext,
    ): ?ConfiguredUnitPrice {
        return $this->configuredUnitPriceCalculator->calculate(
            $productVariantId,
            $productOptionValueIds,
            $marketContext,
        );
    }
}
