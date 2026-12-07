<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Api;

use App\Modules\Inventory\Api\Dto\ProductAvailabilityDto;

interface ProductAvailabilityReader
{
    /**
     * @throws \InvalidArgumentException Při neplatném ID produktu.
     */
    public function getByProductId(int $productId): ProductAvailabilityDto;
}
