<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api\Dto;

use App\Shared\Domain\Money\Money;
use InvalidArgumentException;

/**
 * Cenový rozdíl jedné hodnoty zákaznické volby v konkrétním prodejním trhu a měně.
 *
 * Daňová třída je vlastností hodnoty volby, zatímco taxIncluded patří
 * konkrétnímu měnovému záznamu. Delta může být kladná, nulová i záporná.
 */
final readonly class CustomerOptionPrice
{
    public function __construct(
        public int $productOptionValueId,
        public int $salesMarketId,
        public Money $delta,
        public int $taxClassId,
        public bool $taxIncluded,
    ) {
        if ($this->productOptionValueId < 1 || $this->salesMarketId < 1 || $this->taxClassId < 1) {
            throw new InvalidArgumentException('Příplatek vyžaduje platné ID hodnoty volby, trhu a daňové třídy.');
        }
    }
}
