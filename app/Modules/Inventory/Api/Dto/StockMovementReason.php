<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Api\Dto;

enum StockMovementReason: string
{
    case Receipt = 'receipt';
    case Return = 'return';
    case Adjustment = 'adjustment';
}
