<?php

declare(strict_types=1);

namespace App\Bootstrap\Pricing;

use App\Modules\Catalog\Api\ProductVariantAvailabilityReader;
use App\Modules\Pricing\Api\Dto\VariantOfferAvailabilityEvent;
use App\Modules\Pricing\Api\VariantOfferAvailabilityReader as PricingVariantOfferAvailabilityReader;
use DateTimeImmutable;

/** Převádí veřejnou historii Catalog do portu používaného výpočtem v Pricing. */
final readonly class CatalogVariantOfferAvailabilityService implements PricingVariantOfferAvailabilityReader
{
    public function __construct(private ProductVariantAvailabilityReader $catalogReader) {}

    public function findHistoryForPeriod(
        int $productVariantId,
        DateTimeImmutable $periodStart,
        DateTimeImmutable $periodEnd,
    ): array {
        $events = [];
        foreach ($this->catalogReader->findHistoryForPeriod($productVariantId, $periodStart, $periodEnd) as $event) {
            $events[] = new VariantOfferAvailabilityEvent(
                $event->historyRecordId,
                $event->productVariantId,
                $event->isAvailable,
                $event->effectiveAt,
                $event->reason->value,
            );
        }
        return $events;
    }
}
