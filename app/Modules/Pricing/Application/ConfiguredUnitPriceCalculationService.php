<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Pricing\Api\ConfiguredUnitPriceCalculator;
use App\Modules\Pricing\Api\CustomerOptionPriceReader;
use App\Modules\Pricing\Api\Dto\ConfiguredUnitPrice;
use App\Modules\Pricing\Api\PriceSubjectType;
use App\Modules\Pricing\Api\PriceUnavailableException;
use App\Modules\Pricing\Api\VariantPriceReader;
use InvalidArgumentException;
use UnexpectedValueException;

/**
 * Sestavuje jednotkovou cenu z uložené ceny varianty a vybraných příplatků.
 */
final readonly class ConfiguredUnitPriceCalculationService implements ConfiguredUnitPriceCalculator
{
    public function __construct(
        private VariantPriceReader $variantPriceReader,
        private CustomerOptionPriceReader $customerOptionPriceReader,
    ) {}

    /**
     * @param list<int> $productOptionValueIds
     */
    public function calculate(
        int $productVariantId,
        array $productOptionValueIds,
        MarketContext $marketContext,
    ): ConfiguredUnitPrice {
        if ($productVariantId < 1) {
            throw new InvalidArgumentException('ID varianty musí být kladné.');
        }

        $productOptionValueIds = $this->validateOptionValueIds($productOptionValueIds);

        $basePrice = $this->variantPriceReader->findPrice($productVariantId, $marketContext);
        if ($basePrice === null) {
            throw new PriceUnavailableException(
                PriceSubjectType::VARIANT,
                $productVariantId,
                $marketContext,
            );
        }

        if (
            $basePrice->productVariantId !== $productVariantId
            || $basePrice->salesMarketId !== $marketContext->marketId
            || !$basePrice->amount->currency->equals($marketContext->currency)
        ) {
            throw new UnexpectedValueException('Read API vrátilo základní cenu mimo požadovanou konfiguraci trhu a měny.');
        }

        $optionPrices = [];
        $total = $basePrice->amount;

        foreach ($productOptionValueIds as $optionValueId) {
            $optionPrice = $this->customerOptionPriceReader->findPrice($optionValueId, $marketContext);
            if ($optionPrice === null) {
                throw new PriceUnavailableException(
                    PriceSubjectType::CUSTOMER_OPTION_VALUE,
                    $optionValueId,
                    $marketContext,
                );
            }

            if (
                $optionPrice->productOptionValueId !== $optionValueId
                || $optionPrice->salesMarketId !== $marketContext->marketId
                || !$optionPrice->delta->currency->equals($marketContext->currency)
            ) {
                throw new UnexpectedValueException('Read API vrátilo příplatek mimo požadovanou konfiguraci trhu a měny.');
            }

            $optionPrices[] = $optionPrice;
            $total = $total->add($optionPrice->delta);
        }

        if ($total->minorAmount < 0) {
            throw new UnexpectedValueException('Vybrané slevy převyšují základní cenu konfigurace.');
        }

        return new ConfiguredUnitPrice($basePrice, $optionPrices, $total);
    }

    /**
     * @param array<mixed> $ids
     * @return list<int>
     */
    private function validateOptionValueIds(array $ids): array
    {
        if (!array_is_list($ids)) {
            throw new InvalidArgumentException('Vybrané hodnoty zákaznických voleb musí být předány jako seznam ID.');
        }

        $validatedIds = [];
        $seenIds = [];

        foreach ($ids as $id) {
            if (!is_int($id) || $id < 1) {
                throw new InvalidArgumentException('ID vybrané hodnoty zákaznické volby musí být kladné celé číslo.');
            }

            if (isset($seenIds[$id])) {
                throw new InvalidArgumentException('Stejná hodnota zákaznické volby nesmí být vybrána vícekrát.');
            }

            $seenIds[$id] = true;
            $validatedIds[] = $id;
        }

        return $validatedIds;
    }
}
