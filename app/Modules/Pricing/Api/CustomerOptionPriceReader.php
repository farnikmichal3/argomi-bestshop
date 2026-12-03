<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api;

use App\Modules\Pricing\Api\Dto\CustomerOptionPrice;
use App\Modules\Market\Api\Dto\MarketContext;

/**
 * Veřejný read kontrakt pro příplatek hodnoty zákaznické volby.
 */
interface CustomerOptionPriceReader
{
    /**
     * Vrátí cenový rozdíl v přesně požadované měně.
     *
     * Záporný rozdíl představuje slevu. Kurzový přepočet se neprovádí;
     * chybějící hodnota nebo měnový záznam vrací null.
     *
     * @throws \InvalidArgumentException Při neplatném ID nebo neregistrované měně.
     * @throws \UnexpectedValueException Při nekonzistentních datech v databázi.
     */
    public function findPrice(int $productOptionValueId, MarketContext $marketContext): ?CustomerOptionPrice;
}
