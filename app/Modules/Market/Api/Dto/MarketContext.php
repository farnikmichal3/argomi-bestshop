<?php

declare(strict_types=1);

namespace App\Modules\Market\Api\Dto;

use App\Shared\Domain\Money\Currency;
use InvalidArgumentException;

/**
 * Neměnný obchodní kontext konkrétního trhu a měny.
 *
 * Měna je vždy ověřena proti povoleným měnám trhu. Kód trhu a jeho země
 * zůstávají explicitní; nelze je odvodit pouze z měny nebo locale.
 */
final readonly class MarketContext
{
    public function __construct(
        public int $marketId,
        public string $marketCode,
        public string $countryCode,
        public string $defaultLocale,
        public Currency $currency,
    ) {
        if ($this->marketId < 1) {
            throw new InvalidArgumentException('ID prodejního trhu musí být kladné.');
        }

        if (preg_match('/\A[A-Z0-9_-]{2,32}\z/', $this->marketCode) !== 1) {
            throw new InvalidArgumentException('Kód prodejního trhu má neplatný formát.');
        }

        if (preg_match('/\A[A-Z]{2}\z/', $this->countryCode) !== 1) {
            throw new InvalidArgumentException('Kód země musí být dvoupísmenný ISO kód.');
        }

        if (trim($this->defaultLocale) === '') {
            throw new InvalidArgumentException('Aktivní prodejní trh musí mít výchozí locale.');
        }
    }
}
