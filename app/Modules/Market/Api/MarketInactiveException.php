<?php

declare(strict_types=1);

namespace App\Modules\Market\Api;

use RuntimeException;

final class MarketInactiveException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Požadovaný prodejní trh není aktivní.');
    }
}
