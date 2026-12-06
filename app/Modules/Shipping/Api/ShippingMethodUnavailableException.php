<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Api;

use RuntimeException;

/**
 * Způsob dopravy nelze nabídnout, protože neexistuje nebo není aktivní.
 */
final class ShippingMethodUnavailableException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('shipping.method_unavailable');
    }
}
