<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Api;

use App\Modules\Inventory\Api\Dto\ProductAvailabilityDto;

/**
 * Veřejná vstupní fasáda modulu Inventory.
 */
final readonly class InventoryFacade
{
    public function __construct(
        private ProductAvailabilityReader $productAvailabilityReader,
    ) {}

    /**
     * Vrátí dostupnost všech aktivních variant produktu.
     *
     * @throws \InvalidArgumentException Při neplatném ID produktu.
     */
    public function getProductAvailability(int $productId): ProductAvailabilityDto
    {
        return $this->productAvailabilityReader->getByProductId($productId);
    }
}
