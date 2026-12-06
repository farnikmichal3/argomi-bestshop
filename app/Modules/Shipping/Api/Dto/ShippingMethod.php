<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Api\Dto;

use InvalidArgumentException;

/** Aktivní způsob dopravy dostupný pro administrační ceník. */
final readonly class ShippingMethod
{
    public function __construct(
        public int $id,
        public string $code,
    ) {
        if ($this->id < 1 || preg_match('/\A[A-Za-z0-9][A-Za-z0-9_-]{0,49}\z/', $this->code) !== 1) {
            throw new InvalidArgumentException('Způsob dopravy obsahuje neplatné ID nebo kód.');
        }
    }
}
