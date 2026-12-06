<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Infrastructure\DI;

use Nette\DI\CompilerExtension;

/**
 * DI composition root modulu Shipping.
 *
 * Fasáda a persistence služba se registrují automatickým vyhledáváním
 * tříd se suffixy Facade a Service.
 */
final class ShippingExtension extends CompilerExtension
{
    public function loadConfiguration(): void
    {
        // Veřejná fasáda a persistence služba se registrují konvencí služeb.
    }
}
