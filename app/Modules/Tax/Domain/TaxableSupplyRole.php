<?php

declare(strict_types=1);

namespace App\Modules\Tax\Domain;

/**
 * Daňový vztah doplňkového plnění k hlavnímu plnění.
 *
 * Hodnoty záměrně odpovídají významu katalogové klasifikace, Tax však
 * zůstává nezávislý na veřejných třídách modulu Catalog.
 */
enum TaxableSupplyRole: string
{
    case Unclassified = 'UNCLASSIFIED';
    case AncillaryToMain = 'ANCILLARY_TO_MAIN';
    case CompositeComponent = 'COMPOSITE_COMPONENT';
    case IndependentSupply = 'INDEPENDENT_SUPPLY';
}
