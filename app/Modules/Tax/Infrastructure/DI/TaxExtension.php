<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\DI;

use App\Modules\Tax\Api\TaxCalculator;
use App\Modules\Tax\Infrastructure\Calculation\TaxCalculatorService;
use Nette\DI\CompilerExtension;

/**
 * DI composition root modulu Tax.
 *
 * TaxFacade a TaxClassOptionQueryService se registrují automatickým
 * vyhledáváním tříd se suffixy Facade a Service. Veřejný kontrakt
 * TaxCalculator se explicitně váže na jeho přesnou implementaci.
 */
final class TaxExtension extends CompilerExtension
{
    public function loadConfiguration(): void
    {
        // TaxCalculator je veřejný kontrakt; konkrétní přesnou implementaci
        // proto explicitně připojíme v composition rootu modulu.
        $this->getContainerBuilder()
            ->addDefinition($this->prefix('calculator'))
            ->setType(TaxCalculator::class)
            ->setFactory(TaxCalculatorService::class);
    }
}
