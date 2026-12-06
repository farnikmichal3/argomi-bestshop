<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Api;

use App\Modules\Shipping\Api\Dto\ShippingMethod;

/** Veřejné čtení aktivních způsobů dopravy. */
interface ShippingMethodReader
{
    /** @return list<ShippingMethod> */
    public function findActiveMethods(string $locale): array;
}
