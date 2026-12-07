<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Api\Dto;

use App\Shared\Domain\Quantity\Quantity;
use DateTimeImmutable;

final readonly class StockReservationDto
{
    public function __construct(
        public string $publicId,
        public int $variantId,
        public Quantity $quantity,
        public StockReservationStatus $status,
        public DateTimeImmutable $expiresAt,
    ) {}
}
