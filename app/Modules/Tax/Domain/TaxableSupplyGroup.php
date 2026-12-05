<?php

declare(strict_types=1);

namespace App\Modules\Tax\Domain;

/**
 * Skupina hlavního produktu a jeho zákaznických voleb pro následné daňové
 * posouzení. Neobsahuje sazbu ani nepředjímá právní kvalifikaci plnění.
 */
final readonly class TaxableSupplyGroup
{
    /**
     * @param list<TaxableSupplyComponent> $components
     */
    public function __construct(
        public int $mainTaxClassId,
        public array $components,
    ) {
        if ($mainTaxClassId < 1) {
            throw new \\InvalidArgumentException('Daňová třída hlavního plnění musí být kladná.');
        }

        $seenIds = [];
        foreach ($components as $component) {
            if (!$component instanceof TaxableSupplyComponent) {
                throw new \\InvalidArgumentException('Skupina obsahuje neplatný daňový komponent.');
            }

            if (isset($seenIds[$component->optionValueId])) {
                throw new \\InvalidArgumentException('Daňový komponent je ve skupině uveden vícekrát.');
            }

            $seenIds[$component->optionValueId] = true;
        }
    }
}
