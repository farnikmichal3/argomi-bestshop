<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Api;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Shipping\Api\Dto\ShippingMethodPrice;

/**
 * Veřejný read kontrakt pro cenu způsobu dopravy v explicitním trhu a měně.
 */
interface ShippingMethodPriceReader
{
    /**
     * Vrátí cenu aktivního způsobu dopravy v přesném tržním a měnovém kontextu.
     *
     * Neprovádí kurzový přepočet ani fallback na jiný trh či měnu.
     *
     * @throws ShippingMethodUnavailableException Pokud způsob dopravy neexistuje nebo není aktivní.
     * @throws ShippingPriceUnavailableException Pokud přesná cena pro trh a měnu chybí.
     * @throws \InvalidArgumentException Při neplatném ID nebo měně.
     * @throws \UnexpectedValueException Při nekonzistentních databázových datech.
     */
    public function findPrice(int $shippingMethodId, MarketContext $marketContext): ShippingMethodPrice;
}
