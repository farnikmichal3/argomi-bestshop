<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api\Dto;

use InvalidArgumentException;

/** Veřejný vstup klasifikace hlavního produktu a jeho zákaznických voleb. */
final readonly class TaxableSupplyGroupInput
{
    /**
     * @param list<TaxableSupplyComponentInput> $components
     */
    public function __construct(
        public int $mainTaxClassId,
        public array $components,
    ) {
        if ($mainTaxClassId < 1) {
            throw new InvalidArgumentException('Daňová třída hlavního plnění musí být kladná.');
        }

        $seenIds = [];
        foreach ($components as $component) {
            if (!$component instanceof TaxableSupplyComponentInput) {
                throw new InvalidArgumentException('Vstup obsahuje neplatný daňový komponent.');
            }

            if (isset($seenIds[$component->optionValueId])) {
                throw new InvalidArgumentException('Daňový komponent je ve skupině uveden vícekrát.');
            }

            $seenIds[$component->optionValueId] = true;
        }
    }
}
