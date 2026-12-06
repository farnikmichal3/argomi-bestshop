<?php

declare(strict_types=1);

namespace App\\Bootstrap\\Tax;

use App\\Modules\\Catalog\\Api\\ProductCustomerOptionReader;
use App\\Modules\\Tax\\Api\\CustomerOptionSupplyRole;
use App\\Modules\\Tax\\Api\\Dto\\TaxableSupplyComponentInput;
use App\\Modules\\Tax\\Api\\Dto\\TaxableSupplyGroupAssessment;
use App\\Modules\\Tax\\Api\\Dto\\TaxableSupplyGroupInput;
use App\\Modules\\Tax\\Api\\TaxableSupplyGroupAssessor;
use InvalidArgumentException;
use UnexpectedValueException;

/**
 * Kompoziční adaptér: překládá vybrané veřejné katalogové hodnoty do Tax API.
 * Nevybrané hodnoty produktu nesmějí ovlivnit daňové posouzení konfigurace.
 */
final readonly class CatalogTaxableSupplyGroupAssessmentFactory
{
    public function __construct(
        private ProductCustomerOptionReader $customerOptionReader,
        private TaxableSupplyGroupAssessor $taxableSupplyGroupAssessor,
    ) {}

    /**
     * @param list<int> $selectedOptionValueIds
     */
    public function assessSelectedProductOptions(
        int $productId,
        int $mainTaxClassId,
        array $selectedOptionValueIds,
    ): TaxableSupplyGroupAssessment {
        if ($productId < 1) {
            throw new InvalidArgumentException('ID produktu musí být kladné.');
        }

        $selectedIds = $this->validateSelectedIds($selectedOptionValueIds);
        $configuration = $this->customerOptionReader->findForProduct($productId);

        if ($configuration === null && $selectedIds !== []) {
            throw new InvalidArgumentException('Vybrané hodnoty zákaznických voleb nepatří k produktu.');
        }

        $valuesById = [];

        foreach ($configuration?->options ?? [] as $option) {
            foreach ($option->values as $value) {
                if (isset($valuesById[$value->id])) {
                    throw new UnexpectedValueException('Katalog vrátil duplicitní ID hodnoty zákaznické volby.');
                }

                $valuesById[$value->id] = $value;
            }
        }

        $components = [];

        foreach ($selectedIds as $selectedId) {
            $value = $valuesById[$selectedId] ?? null;

            if ($value === null) {
                throw new InvalidArgumentException('Vybraná hodnota zákaznické volby nepatří k produktu.');
            }

            $components[] = new TaxableSupplyComponentInput(
                $value->id,
                $value->taxClassId,
                CustomerOptionSupplyRole::from($value->taxSupplyRole->value),
            );
        }

        return $this->taxableSupplyGroupAssessor->assess(
            new TaxableSupplyGroupInput($mainTaxClassId, $components),
        );
    }

    /**
     * @param array<mixed> $ids
     * @return list<int>
     */
    private function validateSelectedIds(array $ids): array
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
