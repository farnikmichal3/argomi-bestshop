<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api\Dto;

use App\Shared\Domain\Money\Money;
use InvalidArgumentException;

/**
 * Výsledná jednotková cena konfigurace včetně dohledatelného cenového rozpadu.
 *
 * Jde o nominální součet uložených částek před daňovým vyhodnocením; nejde o konečnou částku k zaplacení.
 * Daňové příznaky zůstávají u jednotlivých původních cenových složek.
 *
 * @phpstan-type OptionPrices list<CustomerOptionPrice>
 */
final readonly class ConfiguredUnitPrice
{
    /**
     * @param list<CustomerOptionPrice> $optionPrices
     */
    public function __construct(
        public VariantPrice $basePrice,
        public array $optionPrices,
        public Money $nominalTotal,
    ) {
        if (!$this->basePrice->amount->currency->equals($this->nominalTotal->currency)) {
            throw new InvalidArgumentException('Základní cena a výsledná cena musí mít stejnou měnu.');
        }

        foreach ($this->optionPrices as $optionPrice) {
            if (
                $optionPrice->salesMarketId !== $this->basePrice->salesMarketId
                || !$optionPrice->delta->currency->equals($this->nominalTotal->currency)
            ) {
                throw new InvalidArgumentException('Všechny cenové složky musí patřit do stejného trhu a měny.');
            }
        }

        if ($this->nominalTotal->minorAmount < 0) {
            throw new InvalidArgumentException('Výsledná jednotková cena nesmí být záporná.');
        }
    }
}
