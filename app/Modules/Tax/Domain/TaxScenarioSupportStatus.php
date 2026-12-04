<?php

declare(strict_types=1);

namespace App\Modules\Tax\Domain;

/** Určuje, zda lze scénář použít pro automatické daňové rozhodnutí. */
enum TaxScenarioSupportStatus: string
{
    case Configurable = 'CONFIGURABLE';
    case ManualReview = 'MANUAL_REVIEW';
    case Unsupported = 'UNSUPPORTED';
}
