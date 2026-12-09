<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Pricing\Api\Dto\ReferencePriceResult;
use DateTimeImmutable;

/** Veřejný kontrakt historického výpočtu nejnižší celkové ceny konfigurace. */
interface ReferencePriceCalculator
{
    /**
     * @param list<int> $selectedOptionValueIds
     */
    public function calculate(
        int $productVariantId,
        array $selectedOptionValueIds,
        MarketContext $marketContext,
        DateTimeImmutable $periodStart,
        DateTimeImmutable $periodEnd,
    ): ReferencePriceResult;
}
