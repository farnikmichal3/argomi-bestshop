<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\DI;

use Nette\DI\CompilerExtension;

/**
 * DI composition root modulu Tax.
 *
 * TaxFacade a TaxClassOptionQueryService se registrují automatickým
 * vyhledáváním tříd se suffixy Facade a Service. TaxCalculatorService
 * implementuje veřejný kontrakt TaxCalculator a je jedinou jeho implementací.
 */
final class TaxExtension extends CompilerExtension
{
    public function loadConfiguration(): void
    {
        // TaxCalculatorService se registruje automatickým vyhledáváním *Service.
    }
}
