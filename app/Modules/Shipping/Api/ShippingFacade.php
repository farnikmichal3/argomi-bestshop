<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Api;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Shipping\Api\Dto\ShippingMethodPrice;

/**
 * Veřejná vstupní fasáda modulu Shipping.
 *
 * Ostatní moduly používají tuto hranici místo interní persistence.
 */
final readonly class ShippingFacade
{
    public function __construct(
        private ShippingMethodPriceReader $shippingMethodPriceReader,
    ) {}

    /**
     * Vrátí přesnou cenu aktivního způsobu dopravy.
     *
     * @throws ShippingMethodUnavailableException Pokud způsob dopravy není aktivní.
     * @throws ShippingPriceUnavailableException Pokud cena pro přesný trh a měnu chybí.
     */
    public function findMethodPrice(int $shippingMethodId, MarketContext $marketContext): ShippingMethodPrice
    {
        return $this->shippingMethodPriceReader->findPrice($shippingMethodId, $marketContext);
    }
}
