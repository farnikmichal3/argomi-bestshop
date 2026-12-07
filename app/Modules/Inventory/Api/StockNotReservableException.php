<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Api;

use RuntimeException;

final class StockNotReservableException extends RuntimeException
{
    public static function forVariant(int $variantId): self
    {
        return new self(sprintf('Variantu %d nelze fyzicky rezervovat.', $variantId));
    }
}
