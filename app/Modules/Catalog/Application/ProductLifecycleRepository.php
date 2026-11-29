<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application;

use App\Modules\Catalog\Domain\Product\ProductStatus;

interface ProductLifecycleRepository
{
    public function findStatus(int $productId): ?ProductStatus;

    public function isTemplate(int $productId): bool;

    public function archiveProduct(int $productId): void;

    public function markAsTemplate(int $productId): void;

    public function removeTemplate(int $productId): void;

    /** Vytvoří nový koncept a zkopíruje obchodní nastavení archivovaného produktu. */
    public function cloneArchivedProduct(int $productId): int;

    /** Vytvoří nový koncept z šablony bez obchodních údajů specifických pro konkrétní zboží. */
    public function cloneTemplateProduct(int $productId): int;
}
