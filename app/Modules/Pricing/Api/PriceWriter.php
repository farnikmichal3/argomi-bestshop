<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Pricing\Api\Dto\CustomerOptionPrice;
use App\Modules\Pricing\Api\Dto\VariantPrice;

/** Veřejný zapisovací kontrakt cen; databázové řádky ani ActiveRow neopouštějí modul. */
interface PriceWriter
{
    public function saveVariantPrice(
        int $productVariantId,
        MarketContext $marketContext,
        int $amountMinor,
        bool $taxIncluded,
        int $adminUserId,
        ?string $note = null,
    ): VariantPrice;

    public function saveCustomerOptionPrice(
        int $productOptionValueId,
        MarketContext $marketContext,
        int $deltaMinor,
        bool $taxIncluded,
        int $adminUserId,
        ?string $note = null,
    ): CustomerOptionPrice;
}
