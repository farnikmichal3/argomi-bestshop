<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api;

use App\Modules\Pricing\Api\Dto\VariantPrice;
use App\Modules\Market\Api\Dto\MarketContext;

/**
 * Veřejný read kontrakt pro cenu varianty v explicitním tržním a měnovém kontextu.
 */
interface VariantPriceReader
{
    /**
     * Vrátí aktuální cenu varianty v přesně zadaném tržním a měnovém kontextu.
     *
     * Neprovádí kurzový přepočet. Pokud cena v měně neexistuje, vrátí null.
     *
     * @throws \InvalidArgumentException Při neplatném ID varianty.
     * @throws \UnexpectedValueException Při nekonzistentních datech v databázi.
     */
    public function findPrice(int $productVariantId, MarketContext $marketContext): ?VariantPrice;
}
