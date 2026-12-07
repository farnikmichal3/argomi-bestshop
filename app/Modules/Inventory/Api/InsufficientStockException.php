<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Api;

use RuntimeException;

final class InsufficientStockException extends RuntimeException
{
    public static function forVariant(int $variantId): self
    {
        return new self(sprintf('Pro variantu %d není dostatek fyzicky dostupných zásob.', $variantId));
    }
}
