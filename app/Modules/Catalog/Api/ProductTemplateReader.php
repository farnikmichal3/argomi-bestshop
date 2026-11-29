<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Api;

use App\Modules\Catalog\Api\Dto\ProductTemplateListItem;
use App\Shared\Domain\Locale\Locale;

/**
 * Veřejné čtení opakovaně použitelných produktových šablon.
 */
interface ProductTemplateReader
{
    /**
     * @return list<ProductTemplateListItem>
     */
    public function findTemplates(Locale $locale): array;

    public function isTemplate(int $productId): bool;
}
