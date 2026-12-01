<?php

declare(strict_types=1);

namespace App\\Modules\\Tax\\Api\\Dto;

use InvalidArgumentException;

/**
 * Přesný výsledek výpočtu DPH bez peněžního zaokrouhlování.
 */
final readonly class TaxCalculation
{
    public function __construct(
        public TaxAmount $net,
        public TaxAmount $tax,
        public TaxAmount $gross,
    ) {
        if (
            !$net->currency->equals($tax->currency)
            || !$net->currency->equals($gross->currency)
        ) {
            throw new InvalidArgumentException('Všechny části daňového výpočtu musí používat stejnou měnu.');
        }
    }
}
