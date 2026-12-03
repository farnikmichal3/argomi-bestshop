<?php

declare(strict_types=1);

namespace App\Modules\Market\Api;

use RuntimeException;

final class MarketCurrencyNotAllowedException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Požadovaná měna není pro tento prodejní trh povolena.');
    }
}
