<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Api\Dto;

use App\Shared\Domain\Quantity\Quantity;

final readonly class StockItemOverviewDto
{
    public function __construct(
        public int $variantId,
        public string $productCode,
        public string $productName,
        public string $sku,
        public bool $hasStockRecord,
        public bool $trackStock,
        public bool $allowBackorder,
        public ?Quantity $quantityOnHand,
        public ?Quantity $quantityReserved,
        public ?Quantity $quantityAvailable,
        public ?Quantity $lowStockThreshold,
    ) {}
}
