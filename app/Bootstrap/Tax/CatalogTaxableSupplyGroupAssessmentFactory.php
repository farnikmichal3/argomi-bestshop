<?php

declare(strict_types=1);

namespace App\Bootstrap\Tax;

use App\Modules\Catalog\Api\ProductCustomerOptionReader;
use App\Modules\Tax\Api\CustomerOptionSupplyRole;
use App\Modules\Tax\Api\Dto\TaxableSupplyComponentInput;
use App\Modules\Tax\Api\Dto\TaxableSupplyGroupInput;
use App\Modules\Tax\Api\Dto\TaxableSupplyGroupAssessment;
use App\Modules\Tax\Api\TaxableSupplyGroupAssessor;
use InvalidArgumentException;

/**
 * Kompoziční adaptér: překládá veřejnou katalogovou konfiguraci do veřejného
 * Tax kontraktu. Žádný z modulů tak nemusí znát interní implementaci druhého.
 */
final readonly class CatalogTaxableSupplyGroupAssessmentFactory
{
    public function __construct(
        private ProductCustomerOptionReader $customerOptionReader,
        private TaxableSupplyGroupAssessor $taxableSupplyGroupAssessor,
    ) {}

    public function assessProductOptions(int $productId, int $mainTaxClassId): TaxableSupplyGroupAssessment
    {
        if ($productId < 1) {
            throw new InvalidArgumentException('ID produktu musí být kladné.');
        }

        $configuration = $this->customerOptionReader->findForProduct($productId);
        if ($configuration === null) {
            return $this->taxableSupplyGroupAssessor->assess(
                new TaxableSupplyGroupInput($mainTaxClassId, []),
            );
        }

        $components = [];

        foreach ($configuration->options as $option) {
            foreach ($option->values as $value) {
                $components[] = new TaxableSupplyComponentInput(
                    $value->id,
                    $value->taxClassId,
                    CustomerOptionSupplyRole::from($value->taxSupplyRole->value),
                );
            }
        }

        return $this->taxableSupplyGroupAssessor->assess(
            new TaxableSupplyGroupInput($mainTaxClassId, $components),
        );
    }
}
