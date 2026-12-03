<?php

declare(strict_types=1);

namespace App\Modules\Market\Api;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Shared\Domain\Money\Currency;

/**
 * Veřejný read kontrakt pro vyřešení explicitního prodejního kontextu.
 */
interface MarketContextReader
{
    /**
     * Načte aktivní trh a ověří, že na něm lze použít požadovanou měnu.
     *
     * @throws MarketNotFoundException Pokud kód trhu neexistuje.
     * @throws MarketInactiveException Pokud trh není aktivní.
     * @throws MarketCurrencyNotAllowedException Pokud měna není pro trh povolena.
     * @throws \InvalidArgumentException Pokud měna není v globálním katalogu nebo má chybnou přesnost.
     * @throws \UnexpectedValueException Pokud databáze obsahuje nekonzistentní data.
     */
    public function resolve(string $marketCode, Currency $currency): MarketContext;
}
