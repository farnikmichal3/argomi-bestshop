<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

use App\Modules\Tax\Api\Dto\TaxableSupplyGroupAssessment;
use App\Modules\Tax\Api\Dto\TaxableSupplyGroupInput;

/** Veřejný kontrakt pro fail-closed kontrolu skupiny zákaznických voleb. */
interface TaxableSupplyGroupAssessor
{
    public function assess(TaxableSupplyGroupInput $input): TaxableSupplyGroupAssessment;
}
