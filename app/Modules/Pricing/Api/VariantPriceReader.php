<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api;

use App\Modules\Pricing\Api\Dto\VariantPrice;
use App\Shared\Domain\Money\Currency;

/**
 * Veřejný read kontrakt pro cenu varianty v požadované měně.
 */
interface VariantPriceReader
{
    /**
     * Vrátí aktuální cenu varianty v přesně zadané měně.
     *
     * Neprovádí kurzový přepočet. Pokud cena v měně neexistuje, vrátí null.
     *
     * @throws \InvalidArgumentException Při neplatném ID varianty.
     * @throws \UnexpectedValueException Při nekonzistentních datech v databázi.
     */
    public function findPrice(int $productVariantId, Currency $currency): ?VariantPrice;
}
