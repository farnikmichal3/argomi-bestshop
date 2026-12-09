<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Api\Dto;

use App\Modules\Catalog\Api\ProductVariantAvailabilityChangeReason;
use DateTimeImmutable;
use InvalidArgumentException;

/** Neměnný historický bod veřejné dostupnosti varianty. */
final readonly class ProductVariantAvailabilityEvent
{
    public function __construct(
        public int $historyRecordId,
        public int $productVariantId,
        public bool $isAvailable,
        public DateTimeImmutable $effectiveAt,
        public ProductVariantAvailabilityChangeReason $reason,
    ) {
        if ($historyRecordId < 1 || $productVariantId < 1) {
            throw new InvalidArgumentException('ID historického bodu a varianty musí být kladné.');
        }
    }
}
