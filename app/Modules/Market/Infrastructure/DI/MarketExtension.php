<?php

declare(strict_types=1);

namespace App\Modules\Market\Infrastructure\DI;

use Nette\DI\CompilerExtension;

/**
 * DI composition root modulu Market.
 *
 * MarketFacade a MarketContextQueryService se registrují automatickým
 * vyhledáváním tříd se suffixy Facade a Service.
 */
final class MarketExtension extends CompilerExtension
{
    public function loadConfiguration(): void
    {
        // Veřejná fasáda a persistence služba se registrují konvencí služeb.
    }
}
