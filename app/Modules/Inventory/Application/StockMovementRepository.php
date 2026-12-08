<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

use App\Modules\Inventory\Api\Dto\StockMovementReason;
use App\Shared\Domain\Quantity\Quantity;

interface StockMovementRepository
{
    public function record(
        int $variantId,
        Quantity $delta,
        StockMovementReason $reason,
        int $adminUserId,
        ?string $note,
    ): void;

    public function setLowStockThreshold(int $variantId, Quantity $threshold): void;
}
