<?php

declare(strict_types=1);

namespace App\Modules\Market\Api\Dto;

/** Aktivní měna výslovně povolená na aktivním prodejním trhu. */
final readonly class MarketCurrencyOption
{
    public function __construct(
        public string $marketCode,
        public string $marketName,
        public string $currencyCode,
        public int $minorUnits,
        public bool $isDefault,
    ) {}
}
