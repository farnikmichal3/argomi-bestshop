<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Api;

use App\Modules\Inventory\Api\Dto\ProductAvailabilityDto;
use App\Modules\Inventory\Api\Dto\StockMovementReason;
use App\Modules\Inventory\Api\Dto\StockReservationDto;
use App\Shared\Domain\Quantity\Quantity;
use DateTimeImmutable;

final readonly class InventoryFacade
{
    public function __construct(
        private ProductAvailabilityReader $productAvailabilityReader,
        private StockReservationWriter $stockReservationWriter,
        private StockMovementWriter $stockMovementWriter,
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

    /** Nastaví limit nízkého skladu pro konkrétní variantu; nula upozornění vypíná. */
    public function setLowStockThreshold(int $variantId, Quantity $threshold): void
    {
        $this->stockMovementWriter->setLowStockThreshold($variantId, $threshold);
    }

    /** Eviduje příjem fyzických zásob. */
    public function receiveStock(int $variantId, Quantity $quantity, ?string $note = null): void
    {
        $this->stockMovementWriter->record($variantId, $quantity, StockMovementReason::Receipt, $note);
    }

    /** Eviduje vratku fyzických zásob. */
    public function returnStock(int $variantId, Quantity $quantity, ?string $note = null): void
    {
        $this->stockMovementWriter->record($variantId, $quantity, StockMovementReason::Return, $note);
    }

    /** Eviduje kladnou nebo zápornou inventurní korekci. */
    public function adjustStock(int $variantId, Quantity $delta, ?string $note = null): void
    {
        $this->stockMovementWriter->record($variantId, $delta, StockMovementReason::Adjustment, $note);
    }
}
