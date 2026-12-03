<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api\Dto;

use App\Shared\Domain\Money\Money;
use InvalidArgumentException;

/**
 * Aktuální cena jedné varianty v konkrétním prodejním trhu a měně.
 *
 * Částka je vždy Money v nejmenších jednotkách měny. Příznak taxIncluded
 * určuje, zda uložená částka představuje cenu včetně DPH.
 */
final readonly class VariantPrice
{
    public function __construct(
        public int $productVariantId,
        public int $salesMarketId,
        public Money $amount,
        public bool $taxIncluded,
    ) {
        if ($this->productVariantId < 1 || $this->salesMarketId < 1) {
            throw new InvalidArgumentException('Cena varianty vyžaduje kladné ID varianty a prodejního trhu.');
        }

        if ($this->amount->minorAmount < 0) {
            throw new InvalidArgumentException('Cena varianty nesmí být záporná.');
        }
    }
}
