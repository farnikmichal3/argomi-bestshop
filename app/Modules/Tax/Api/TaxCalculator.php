<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

use App\Modules\Tax\Api\Dto\RoundedTaxCalculation;
use App\Modules\Tax\Api\Dto\TaxCalculation;
use App\Modules\Tax\Api\Dto\TaxRate;
use App\Shared\Domain\Money\Money;

/**
 * Veřejný kontrakt pro přesný i peněžně zaokrouhlený výpočet DPH.
 */
interface TaxCalculator
{
    /** Vypočítá přesnou DPH z částky bez DPH bez zaokrouhlování. */
    public function calculateFromNet(Money $net, TaxRate $rate): TaxCalculation;

    /** Vypočítá přesný základ a DPH z částky včetně DPH bez zaokrouhlování. */
    public function calculateFromGross(Money $gross, TaxRate $rate): TaxCalculation;

    /** Zaokrouhlí DPH; základ zůstane zachován a celková částka se dopočítá. */
    public function calculateRoundedFromNet(Money $net, TaxRate $rate): RoundedTaxCalculation;

    /** Zaokrouhlí DPH; celková částka zůstane zachována a základ se dopočítá. */
    public function calculateRoundedFromGross(Money $gross, TaxRate $rate): RoundedTaxCalculation;
}
