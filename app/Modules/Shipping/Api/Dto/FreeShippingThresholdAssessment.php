<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Api\Dto;

use App\Shared\Domain\Money\Money;
use InvalidArgumentException;

/**
 * Neměnný výsledek vyhodnocení dopravy zdarma pro konkrétní metodu a trh.
 */
final readonly class FreeShippingThresholdAssessment
{
    public function __construct(
        public int $shippingMethodId,
        public int $salesMarketId,
        public Money $eligibleSubtotal,
        public ?Money $threshold,
        public FreeShippingThresholdStatus $status,
    ) {
        if ($this->shippingMethodId < 1 || $this->salesMarketId < 1) {
            throw new InvalidArgumentException('Vyhodnocení dopravy zdarma vyžaduje platné ID metody a trhu.');
        }

        if ($this->eligibleSubtotal->minorAmount < 0) {
            throw new InvalidArgumentException('Způsobilý součet objednávky nesmí být záporný.');
        }

        if (
            $this->threshold !== null
            && (
                $this->threshold->minorAmount < 0
                || !$this->threshold->currency->equals($this->eligibleSubtotal->currency)
            )
        ) {
            throw new InvalidArgumentException('Hranice dopravy zdarma musí být nezáporná a ve stejné měně.');
        }

        if (
            ($this->status === FreeShippingThresholdStatus::NOT_CONFIGURED) !== ($this->threshold === null)
        ) {
            throw new InvalidArgumentException('Stav vyhodnocení neodpovídá přítomnosti nakonfigurované hranice.');
        }
    }
}
