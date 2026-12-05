<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api\Dto;

use App\Shared\Domain\Money\Money;
use InvalidArgumentException;

/**
 * Cenový rozdíl jedné hodnoty zákaznické volby v konkrétním prodejním trhu a měně.
 *
 * DTO obsahuje pouze cenová data; daňová klasifikace hodnoty volby patří
 * Catalogu. taxIncluded náleží konkrétnímu měnovému záznamu.
 */
final readonly class CustomerOptionPrice
{
    public function __construct(
        public int $productOptionValueId,
        public int $salesMarketId,
        public Money $delta,
        public bool $taxIncluded,
    ) {
        if ($this->productOptionValueId < 1 || $this->salesMarketId < 1) {
            throw new InvalidArgumentException('Příplatek vyžaduje platné ID hodnoty volby a trhu.');
        }
    }
}
