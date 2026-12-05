<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api\Dto;

use App\Modules\Tax\Api\CustomerOptionSupplyRole;
use InvalidArgumentException;

/** Veřejný vstup jedné zákaznické volby do daňového posouzení. */
final readonly class TaxableSupplyComponentInput
{
    public function __construct(
        public int $optionValueId,
        public int $taxClassId,
        public CustomerOptionSupplyRole $role,
    ) {
        if ($optionValueId < 1 || $taxClassId < 1) {
            throw new InvalidArgumentException('Identifikátory daňového komponentu musí být kladné.');
        }
    }
}
