<?php

declare(strict_types=1);

namespace App\Bootstrap\Tax;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Pricing\Api\ConfiguredUnitPriceCalculator;
use App\Modules\Pricing\Api\Dto\ConfiguredUnitPrice;

/**
 * Orchestrace daňové klasifikace a nominální ceny konkrétní konfigurace.
 *
 * Tax zůstává vlastníkem posouzení, Pricing výpočtu ceny a Catalog konfigurace.
 * Tato kompoziční služba pouze vynucuje jejich správné pořadí.
 */
final readonly class ConfiguredProductPriceAssessmentService
{
    public function __construct(
        private CatalogTaxableSupplyGroupAssessmentFactory $taxableSupplyGroupAssessmentFactory,
        private ConfiguredUnitPriceCalculator $configuredUnitPriceCalculator,
    ) {}

    /**
     * @param list<int> $selectedOptionValueIds
     */
    public function calculate(
        int $productId,
        int $mainTaxClassId,
        int $productVariantId,
        array $selectedOptionValueIds,
        MarketContext $marketContext,
    ): ConfiguredUnitPrice {
        $assessment = $this->taxableSupplyGroupAssessmentFactory->assessSelectedProductOptions(
            $productId,
            $mainTaxClassId,
            $selectedOptionValueIds,
        );

        if (!$assessment->hasCompleteRelationshipClassification()) {
            throw new TaxableSupplyGroupNotReadyException($assessment);
        }

        return $this->configuredUnitPriceCalculator->calculate(
            $productVariantId,
            $selectedOptionValueIds,
            $marketContext,
        );
    }
}
