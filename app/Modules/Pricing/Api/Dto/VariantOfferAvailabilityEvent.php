<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api\Dto;

use DateTimeImmutable;
use InvalidArgumentException;

/** Historický bod dostupnosti varianty pro výpočet referenční ceny. */
final readonly class VariantOfferAvailabilityEvent
{
    public function __construct(
        public int $historyRecordId,
        public int $productVariantId,
        public bool $isAvailable,
        public DateTimeImmutable $effectiveAt,
        public string $reason,
    ) {
        if ($historyRecordId < 1 || $productVariantId < 1 || trim($reason) === '') {
            throw new InvalidArgumentException('Událost dostupnosti varianty není platná.');
        }
    }
}
