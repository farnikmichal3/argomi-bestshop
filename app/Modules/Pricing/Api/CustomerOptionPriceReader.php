<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Pricing\Api\Dto\CustomerOptionPrice;
use App\Modules\Pricing\Api\PriceUnavailableException;

/**
 * Veřejný read kontrakt pro příplatek hodnoty zákaznické volby.
 */
interface CustomerOptionPriceReader
{
    /**
     * Vrátí cenový rozdíl v přesně požadované měně.
     *
     * Záporný rozdíl představuje slevu. Kurzový přepočet se neprovádí;
     * chybějící cenový záznam vyvolá typovanou výjimku.
     *
     * @throws PriceUnavailableException Pokud chybí příplatek pro požadovaný trh a měnu.
     * @throws \InvalidArgumentException Při neplatném ID nebo neregistrované měně.
     * @throws \UnexpectedValueException Při nekonzistentních datech v databázi.
     */
    public function findPrice(int $productOptionValueId, MarketContext $marketContext): CustomerOptionPrice;
}
