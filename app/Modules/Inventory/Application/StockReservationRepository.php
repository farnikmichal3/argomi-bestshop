<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

use App\Shared\Domain\PublicId\PublicId;
use App\Shared\Domain\Quantity\Quantity;
use DateTimeImmutable;

interface StockReservationRepository
{
    public function create(
        int $variantId,
        PublicId $publicId,
        Quantity $quantity,
        DateTimeImmutable $expiresAt,
        DateTimeImmutable $now,
    ): void;

    public function release(string $publicId, DateTimeImmutable $now): bool;

    public function consumeForOrderItem(string $publicId, int $orderItemId, DateTimeImmutable $now): bool;

    public function expireDue(DateTimeImmutable $now, int $limit): int;
}
