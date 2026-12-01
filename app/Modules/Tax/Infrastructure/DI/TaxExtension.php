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
 * vyhledáváním tříd se suffixy Facade a Service. Extension je připravena
 * pro budoucí explicitní vazby a konfiguraci modulu; služby neregistruje
 * podruhé.
 */
final class TaxExtension extends CompilerExtension
{
    public function loadConfiguration(): void
    {
        // TaxCalculator je veřejný kontrakt; konkrétní přesnou implementaci\n        // proto explicitně připojíme v composition rootu modulu.\n        $this->getContainerBuilder()\n            ->addDefinition($this->prefix('calculator'))\n            ->setType(TaxCalculator::class)\n            ->setFactory(TaxCalculatorService::class);
    }
}
