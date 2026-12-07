<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Api\Dto;

enum VariantAvailabilityStatus: string
{
    case InStock = 'in_stock';
    case OutOfStock = 'out_of_stock';
    case Backorder = 'backorder';
    case Untracked = 'untracked';
    case MissingStockRecord = 'missing_stock_record';
}
