<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Api;

use App\Modules\Inventory\Api\Dto\StockItemOverviewDto;
use App\Modules\Inventory\Api\Dto\StockMovementOverviewDto;

interface InventoryAdminReader
{
    /** @return list<StockItemOverviewDto> */
    public function getStockOverview(string $locale): array;

    /**
     * @return list<StockMovementOverviewDto>
     */
    public function getMovementHistory(string $locale, ?int $variantId = null, int $limit = 100): array;
}
