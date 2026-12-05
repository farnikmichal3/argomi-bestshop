<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Pricing\Api\Dto\ConfiguredUnitPrice;

/**
 * Veřejný kontrakt pro výpočet ceny konkrétní konfigurace varianty.
 */
interface ConfiguredUnitPriceCalculator
{
    /**
     * Sečte základní cenu a cenové rozdíly vybraných hodnot zákaznických voleb.
     *
     * Chybějící základní cena nebo příplatek vyvolá typovanou výjimku.
     * Chybějící cenový záznam nikdy nepovažuje za nulovou částku.
     *
     * @param list<int> $productOptionValueIds Jedinečná ID zvolených hodnot.
     * @throws PriceUnavailableException Pokud chybí cena pro požadovaný trh a měnu.
     */
    public function calculate(
        int $productVariantId,
        array $productOptionValueIds,
        MarketContext $marketContext,
    ): ConfiguredUnitPrice;
}
