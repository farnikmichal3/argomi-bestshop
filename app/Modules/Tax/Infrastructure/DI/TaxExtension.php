<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\DI;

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
        // Veřejná fasáda a databázová služba používají projektové konvence.
    }
}
