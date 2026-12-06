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
        public string $name,
    ) {
        if (
            $this->id < 1
            || preg_match('/\A[A-Za-z0-9][A-Za-z0-9_-]{0,49}\z/', $this->code) !== 1
            || trim($this->name) === ''
        ) {
            throw new InvalidArgumentException('Způsob dopravy obsahuje neplatné ID, kód nebo název.');
        }
    }
}
