<?php

declare(strict_types=1);

namespace App\Modules\Market\Api;

use App\Modules\Market\Api\Dto\MarketCurrencyOption;

interface MarketCurrencyOptionReader
{
    /** @return list<MarketCurrencyOption> Pouze aktivní trhy a jejich aktivní povolené měny. */
    public function findActiveOptions(): array;
}
