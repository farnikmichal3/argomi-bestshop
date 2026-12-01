<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

use App\Modules\Tax\Api\Dto\TaxClassOption;
use App\Modules\Tax\Api\Dto\TaxRate;
use DateTimeImmutable;

/**
 * Veřejná vstupní fasáda modulu Tax.
 *
 * Ostatní moduly používají fasádu pro společné daňové operace.
 * Úzký TaxClassOptionReader zůstává dostupný pro případy, které potřebují
 * pouze nabídku daňových tříd, například katalogový editor.
 */
final readonly class TaxFacade
{
    public function __construct(
        private TaxClassOptionReader $taxClassOptionReader,
        private TaxRateReader $taxRateReader,\n        private TaxCalculator $taxCalculator,
    ) {}

    /** @return list<TaxClassOption> */
    public function findTaxClassOptions(): array
    {
        return $this->taxClassOptionReader->findOptions();
    }

    /**
     * Vrátí sazbu platnou pro daňovou třídu, zemi a zadaný kalendářní den.
     */
    public function findEffectiveRate(
        int $taxClassId,
        string $countryCode,
        DateTimeImmutable $date,
    ): ?TaxRate {
        return $this->taxRateReader->findEffectiveRate($taxClassId, $countryCode, $date);
    }
}
