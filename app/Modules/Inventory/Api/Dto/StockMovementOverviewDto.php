<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Api\Dto;

use App\Shared\Domain\Quantity\Quantity;
use DateTimeImmutable;

final readonly class StockMovementOverviewDto
{
    public function __construct(
        public int $id,
        public int $variantId,
        public string $sku,
        public string $productName,
        public Quantity $delta,
        public string $reason,
        public string $actorType,
        public ?string $adminEmail,
        public ?string $note,
        public DateTimeImmutable $createdAt,
    ) {}
}
