<?php

declare(strict_types=1);

namespace App\\Modules\\Tax\\Api;

use App\\Modules\\Tax\\Api\\Dto\\TaxCalculation;
use App\\Modules\\Tax\\Api\\Dto\\TaxRate;
use App\\Shared\\Domain\\Money\\Money;

/**
 * Veřejný kontrakt pro přesný výpočet DPH bez zaokrouhlování.
 */
interface TaxCalculator
{
    /** Vypočítá DPH z částky bez DPH. */
    public function calculateFromNet(Money $net, TaxRate $rate): TaxCalculation;

    /** Vypočítá základ a DPH z částky včetně DPH. */
    public function calculateFromGross(Money $gross, TaxRate $rate): TaxCalculation;
}
