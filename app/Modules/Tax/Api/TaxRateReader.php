<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

use App\Modules\Tax\Api\Dto\TaxRate;
use DateTimeImmutable;

/**
 * Veřejný read kontrakt pro sazbu platnou v konkrétní zemi a kalendářní den.
 */
interface TaxRateReader
{
    /**
     * Vrátí jedinou sazbu platnou pro kombinaci třídy, země a dne.
     *
     * @throws \InvalidArgumentException Při neplatném ID třídy nebo kódu země.
     * @throws \UnexpectedValueException Pokud databáze obsahuje překrývající se sazby.
     */
    public function findEffectiveRate(
        int $taxClassId,
        string $countryCode,
        DateTimeImmutable $date,
    ): ?TaxRate;
}
