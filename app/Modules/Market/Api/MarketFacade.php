<?php

declare(strict_types=1);

namespace App\Modules\Market\Api;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Market\Api\Dto\MarketCurrencyOption;
use App\Shared\Domain\Money\Currency;

/**
 * Veřejná vstupní fasáda modulu Market.
 *
 * Volající musí trh určit explicitně; fasáda jej neodvozuje z měny,
 * jazyka, země doručení ani globální výchozí měny.
 */
final readonly class MarketFacade
{
    public function __construct(
        private MarketContextReader $marketContextReader,
        private MarketCurrencyOptionReader $marketCurrencyOptionReader,
    ) {}

    public function resolveContext(string $marketCode, Currency $currency): MarketContext
    {
        return $this->marketContextReader->resolve($marketCode, $currency);
    }

    /** @return list<MarketCurrencyOption> */
    public function findActiveCurrencyOptions(): array
    {
        return $this->marketCurrencyOptionReader->findActiveOptions();
    }
}
