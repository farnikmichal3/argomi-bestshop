<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Api;

interface ProductImageWriter
{
    /** @param array<string, string> $altTranslations */
    public function assign(
        int $productId,
        ?int $variantId,
        int $mediaAssetId,
        ?string $altText = null,
        int $sortOrder = 0,
        bool $isPrimary = false,
        array $altTranslations = [],
    ): int;

    /** @param array<string, string> $altTranslations */
    public function update(int $productId, int $imageId, ?string $altText, int $sortOrder, array $altTranslations = []): void;

    public function remove(int $productId, int $imageId): void;

    public function setPrimary(int $productId, int $imageId): void;
}
