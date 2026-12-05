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
     * Kurzový přepočet se neprovádí; chybějící cena vyvolá typovanou výjimku.
     *
     * @throws PriceUnavailableException Pokud cena varianty není nastavena pro požadovaný trh a měnu.
     */
    public function findVariantPrice(int $productVariantId, MarketContext $marketContext): VariantPrice
    {
        $price = $this->variantPriceReader->findPrice($productVariantId, $marketContext);
        if ($price === null) {
            throw new PriceUnavailableException(PriceSubjectType::VARIANT, $productVariantId, $marketContext);
        }

        return $price;
    }

    /**
     * Vrátí cenový rozdíl zvolené hodnoty v přesně požadované měně.
     *
     * Vrací pouze cenový rozdíl a informaci, zda je částka včetně daně.
     * Chybějící cena vyvolá typovanou výjimku; kurzový přepočet se neprovádí.
     * Daňovou klasifikaci hodnoty volby poskytuje veřejné API Catalog.
     *
     * @throws PriceUnavailableException Pokud příplatek není nastaven pro požadovaný trh a měnu.
     */
    public function findCustomerOptionPrice(int $productOptionValueId, MarketContext $marketContext): CustomerOptionPrice
    {
        $price = $this->customerOptionPriceReader->findPrice($productOptionValueId, $marketContext);
        if ($price === null) {
            throw new PriceUnavailableException(
                PriceSubjectType::CUSTOMER_OPTION_VALUE,
                $productOptionValueId,
                $marketContext,
            );
        }

        return $price;
    }
    /**
     * Vypočítá jednotkovou cenu varianty včetně všech vybraných příplatků/slev.
     * Chybějící základní cena nebo cena některé vybrané hodnoty vyvolá typovanou výjimku.
     *
     * @throws PriceUnavailableException Pokud některá cena není nastavena pro požadovaný trh a měnu.
     *
     * @param list<int> $productOptionValueIds
     */
    public function calculateConfiguredUnitPrice(
        int $productVariantId,
        array $productOptionValueIds,
        MarketContext $marketContext,
    ): ConfiguredUnitPrice {
        return $this->configuredUnitPriceCalculator->calculate(
            $productVariantId,
            $productOptionValueIds,
            $marketContext,
        );
    }
}
