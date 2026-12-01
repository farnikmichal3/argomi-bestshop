<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api\Dto;

use App\Shared\Domain\Money\Money;
use InvalidArgumentException;

/**
 * Peněžní výsledek DPH po zaokrouhlení na minor units.
 */
final readonly class RoundedTaxCalculation
{
    public function __construct(
        public Money $net,
        public Money $tax,
        public Money $gross,
    ) {
        if (
            !$net->currency->equals($tax->currency)
            || !$net->currency->equals($gross->currency)
        ) {
            throw new InvalidArgumentException('Všechny části daňového výpočtu musí používat stejnou měnu.');
        }

        if (!$net->add($tax)->equals($gross)) {
            throw new InvalidArgumentException('Základ a daň musí přesně odpovídat celkové částce.');
        }
    }
}
