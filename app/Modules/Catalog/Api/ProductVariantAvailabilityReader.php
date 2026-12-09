<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Api;

use App\Modules\Catalog\Api\Dto\ProductVariantAvailabilityEvent;
use DateTimeImmutable;

/** Veřejné čtení historie veřejné dostupnosti varianty včetně stavu před oknem; konec intervalu je exkluzivní. */
interface ProductVariantAvailabilityReader
{
    /**
     * Vrátí poslední známý stav nejpozději k začátku okna a všechny změny v okně.
     *
     * @return list<ProductVariantAvailabilityEvent>
     */
    public function findHistoryForPeriod(
        int $productVariantId,
        DateTimeImmutable $periodStart,
        DateTimeImmutable $periodEnd,
    ): array;
}
