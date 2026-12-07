<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Api\Dto;

enum StockReservationStatus: string
{
    case Active = 'active';
    case Released = 'released';
    case Expired = 'expired';
    case Consumed = 'consumed';
}
