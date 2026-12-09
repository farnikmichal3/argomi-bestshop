<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Pricing\Api\Dto\PriceHistoryPoint;
use DateTimeImmutable;

/** Veřejné čtení append-only historie cenových složek v explicitním trhu. */
interface PriceHistoryReader
{
    /**
     * Vrátí poslední bod účinný na začátku období a změny v polootevřeném intervalu [start, end).
     *
     * @return list<PriceHistoryPoint>
     */
    public function findHistory(
        PriceSubjectType $subjectType,
        int $subjectId,
        MarketContext $marketContext,
        DateTimeImmutable $periodStart,
        DateTimeImmutable $periodEnd,
    ): array;
}
