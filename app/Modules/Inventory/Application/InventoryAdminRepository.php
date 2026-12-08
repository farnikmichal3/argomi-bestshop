<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

use App\Modules\Inventory\Api\Dto\StockItemOverviewDto;
use App\Modules\Inventory\Api\Dto\StockMovementOverviewDto;

interface InventoryAdminRepository
{
    /** @return list<StockItemOverviewDto> */
    public function findStockOverview(string $locale): array;

    /** @return list<StockMovementOverviewDto> */
    public function findMovementHistory(string $locale, ?int $variantId, int $limit): array;
}
