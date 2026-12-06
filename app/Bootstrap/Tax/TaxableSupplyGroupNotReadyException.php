<?php

declare(strict_types=1);

namespace App\Bootstrap\Tax;

use App\Modules\Tax\Api\Dto\TaxableSupplyGroupAssessment;
use RuntimeException;

/**
 * Brání pokračování cenového toku při neúplné nebo ručně posuzované klasifikaci.
 */
final class TaxableSupplyGroupNotReadyException extends RuntimeException
{
    public function __construct(public readonly TaxableSupplyGroupAssessment $assessment)
    {
        parent::__construct('tax.taxable_supply_group_not_ready');
    }
}
