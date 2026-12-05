<?php

declare(strict_types=1);

namespace App\Modules\Tax\Domain;

/** Neměnný vstupní popis jedné zákaznické volby pro daňové posouzení. */
final readonly class TaxableSupplyComponent
{
    public function __construct(
        public int $optionValueId,
        public int $taxClassId,
        public TaxableSupplyRole $role,
    ) {
        if ($optionValueId < 1 || $taxClassId < 1) {
            throw new \\InvalidArgumentException('Identifikátory daňového komponentu musí být kladné.');
        }
    }
}
