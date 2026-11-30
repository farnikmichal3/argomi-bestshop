<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

use App\Modules\Tax\Api\Dto\TaxClassOption;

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
    ) {}

    /** @return list<TaxClassOption> */
    public function findTaxClassOptions(): array
    {
        return $this->taxClassOptionReader->findOptions();
    }
}
