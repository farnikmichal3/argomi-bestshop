<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Api;

use App\Modules\Inventory\Api\Dto\StockMovementReason;
use App\Shared\Domain\Quantity\Quantity;

interface StockMovementWriter
{
    public function record(int $variantId, Quantity $delta, StockMovementReason $reason, ?string $note): void;
}
