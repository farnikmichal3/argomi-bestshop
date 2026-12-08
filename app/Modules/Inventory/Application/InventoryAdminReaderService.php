<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

use App\Modules\Inventory\Api\Dto\StockItemOverviewDto;
use App\Modules\Inventory\Api\Dto\StockMovementOverviewDto;
use App\Modules\Inventory\Api\InventoryAdminReader;
use InvalidArgumentException;

final readonly class InventoryAdminReaderService implements InventoryAdminReader
{
    public function __construct(
        private InventoryAdminRepository $repository,
    ) {}

    public function getStockOverview(string $locale): array
    {
        $this->validateLocale($locale);

        return $this->repository->findStockOverview($locale);
    }

    public function getMovementHistory(string $locale, ?int $variantId = null, int $limit = 100): array
    {
        $this->validateLocale($locale);

        if ($variantId !== null && $variantId < 1) {
            throw new InvalidArgumentException('ID varianty musí být kladné.');
        }

        if ($limit < 1 || $limit > 200) {
            throw new InvalidArgumentException('Limit historie musí být v rozsahu 1 až 200.');
        }

        return $this->repository->findMovementHistory($locale, $variantId, $limit);
    }

    private function validateLocale(string $locale): void
    {
        if (preg_match('/\A[a-z]{2,3}(?:-[A-Z]{2})?\z/D', $locale) !== 1) {
            throw new InvalidArgumentException('Kód jazyka není platný.');
        }
    }
}
