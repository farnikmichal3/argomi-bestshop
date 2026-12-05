<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

/** Veřejný daňový kontrakt pro vztah zákaznické volby k hlavnímu plnění. */
enum CustomerOptionSupplyRole: string
{
    case Unclassified = 'UNCLASSIFIED';
    case AncillaryToMain = 'ANCILLARY_TO_MAIN';
    case CompositeComponent = 'COMPOSITE_COMPONENT';
    case IndependentSupply = 'INDEPENDENT_SUPPLY';
}
