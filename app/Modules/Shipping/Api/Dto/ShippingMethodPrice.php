<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Api\Dto;

use App\Shared\Domain\Money\Money;
use InvalidArgumentException;

/**
 * Neměnný cenový záznam způsobu dopravy pro konkrétní trh a měnu.
 *
 * Volitelná hranice dopravy zdarma je pouze načtený obchodní údaj;
 * její vyhodnocení patří do samostatné aplikační operace Shipping.
 */
final readonly class ShippingMethodPrice
{
    public function __construct(
        public int $shippingMethodId,
        public string $shippingMethodCode,
        public int $salesMarketId,
        public Money $amount,
        public bool $taxIncluded,
        public ?Money $freeFromAmount,
    ) {
        if ($this->shippingMethodId < 1 || $this->salesMarketId < 1) {
            throw new InvalidArgumentException('Cena dopravy vyžaduje kladné ID způsobu dopravy a prodejního trhu.');
        }

        if (preg_match('/\\A[A-Za-z0-9][A-Za-z0-9_-]{0,49}\\z/', $this->shippingMethodCode) !== 1) {
            throw new InvalidArgumentException('Kód způsobu dopravy má neplatný formát.');
        }

        if ($this->amount->minorAmount < 0) {
            throw new InvalidArgumentException('Cena dopravy nesmí být záporná.');
        }

        if (
            $this->freeFromAmount !== null
            && (
                !$this->freeFromAmount->currency->equals($this->amount->currency)
                || $this->freeFromAmount->minorAmount < 0
            )
        ) {
            throw new InvalidArgumentException('Hranice dopravy zdarma musí být nezáporná částka ve stejné měně.');
        }
    }
}
