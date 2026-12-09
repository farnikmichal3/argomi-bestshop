<?php

declare(strict_types=1);

namespace App\\Modules\\Pricing\\Api;

use App\\Modules\\Market\\Api\\Dto\\MarketContext;

/** Ověření právně schválené jednotky referenční ceny pro konkrétní nabídku. */
interface ReferencePricePolicyReader
{
    /**
     * @param list<int> $selectedOptionValueIds
     */
    public function isLegalReferenceUnitVerified(
        int $productVariantId,
        array $selectedOptionValueIds,
        MarketContext $marketContext,
        ReferencePriceChannel $channel,
    ): bool;
}
