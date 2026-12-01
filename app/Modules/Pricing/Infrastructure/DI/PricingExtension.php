<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Infrastructure\DI;

use Nette\DI\CompilerExtension;

/**
 * DI composition root modulu Pricing.
 *
 * PricingFacade a budoucí služby se registrují automatickým vyhledáváním
 * tříd se suffixy Facade a Service.
 */
final class PricingExtension extends CompilerExtension
{
    public function loadConfiguration(): void
    {
        // Veřejná fasáda se registruje automatickým vyhledáváním *Facade.
    }
}
