<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api;

use App\Modules\Pricing\Api\Dto\VariantOfferAvailabilityEvent;
use DateTimeImmutable;

/** Port pro historickou dostupnost varianty; adaptér dodává Bootstrap z Catalog API. */
interface VariantOfferAvailabilityReader
{
    /** @return list<VariantOfferAvailabilityEvent> */
    public function findHistoryForPeriod(
        int $productVariantId,
        DateTimeImmutable $periodStart,
        DateTimeImmutable $periodEnd,
    ): array;
}
