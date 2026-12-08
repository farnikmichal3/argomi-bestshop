<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Api;

use App\Modules\Inventory\Api\Dto\ProductAvailabilityDto;
use App\Modules\Inventory\Api\Dto\StockItemOverviewDto;
use App\Modules\Inventory\Api\Dto\StockMovementOverviewDto;
use App\Modules\Inventory\Api\Dto\StockMovementReason;
use App\Modules\Inventory\Api\Dto\StockReservationDto;
use App\Shared\Domain\Quantity\Quantity;
use DateTimeImmutable;

final readonly class InventoryFacade
{
    public function __construct(
        private ProductAvailabilityReader $productAvailabilityReader,
        private InventoryAdminReader $inventoryAdminReader,
        private StockReservationWriter $stockReservationWriter,
        private StockMovementWriter $stockMovementWriter,
    ) {}

    /** @throws \InvalidArgumentException */
    public function getProductAvailability(int $productId): ProductAvailabilityDto
    {
        return $this->productAvailabilityReader->getByProductId($productId);
    }

    /** @return list<StockItemOverviewDto> */
    public function getStockOverview(string $locale): array
    {
        return $this->inventoryAdminReader->getStockOverview($locale);
    }

    /** @return list<StockMovementOverviewDto> */
    public function getMovementHistory(string $locale, ?int $variantId = null, int $limit = 100): array
    {
        return $this->inventoryAdminReader->getMovementHistory($locale, $variantId, $limit);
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

    /** Eviduje příjem fyzických zásob s ověřeným autorem. */
    public function receiveStock(int $variantId, Quantity $quantity, int $adminUserId, ?string $note = null): void
    {
        $this->stockMovementWriter->record($variantId, $quantity, StockMovementReason::Receipt, $adminUserId, $note);
    }

    /** Eviduje vratku fyzických zásob s ověřeným autorem. */
    public function returnStock(int $variantId, Quantity $quantity, int $adminUserId, ?string $note = null): void
    {
        $this->stockMovementWriter->record($variantId, $quantity, StockMovementReason::Return, $adminUserId, $note);
    }

    /** Eviduje kladnou nebo zápornou inventurní korekci s ověřeným autorem. */
    public function adjustStock(int $variantId, Quantity $delta, int $adminUserId, ?string $note = null): void
    {
        $this->stockMovementWriter->record($variantId, $delta, StockMovementReason::Adjustment, $adminUserId, $note);
    }
}
