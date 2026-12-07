<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Api;

use App\Modules\Inventory\Api\Dto\ProductAvailabilityDto;
use App\Modules\Inventory\Api\Dto\StockReservationDto;
use App\Shared\Domain\Quantity\Quantity;
use DateTimeImmutable;

final readonly class InventoryFacade
{
    public function __construct(
        private ProductAvailabilityReader $productAvailabilityReader,
        private StockReservationWriter $stockReservationWriter,\n        private StockMovementWriter $stockMovementWriter,
    ) {}

    /** @throws \InvalidArgumentException */
    public function getProductAvailability(int $productId): ProductAvailabilityDto
    {
        return $this->productAvailabilityReader->getByProductId($productId);
    }

    public function createReservation(int $variantId, Quantity $quantity, DateTimeImmutable $expiresAt): StockReservationDto
    {
        return $this->stockReservationWriter->createReservation($variantId, $quantity, $expiresAt);
    }

    public function releaseReservation(string $publicId): bool
    {
        return $this->stockReservationWriter->releaseReservation($publicId);
    }

    public function consumeReservationForOrderItem(string $publicId, int $orderItemId): bool
    {
        return $this->stockReservationWriter->consumeReservationForOrderItem($publicId, $orderItemId);
    }

    public function expireDueReservations(int $limit = 100): int
    {
        return $this->stockReservationWriter->expireDueReservations($limit);
    }
}
