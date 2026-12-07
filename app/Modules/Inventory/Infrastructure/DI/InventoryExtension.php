<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\DI;

use Nette\DI\CompilerExtension;

/**
 * DI composition root modulu Inventory.
 *
 * Fasáda a aplikační služby se registrují automatickým vyhledáváním.
 */
final class InventoryExtension extends CompilerExtension
{
    public function loadConfiguration(): void
    {
        // Veřejná fasáda a služby se registrují automatickým vyhledáváním.
    }
}
