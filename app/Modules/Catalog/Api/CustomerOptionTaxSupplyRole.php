<?php

declare(strict_types=1);

namespace App\\Modules\\Catalog\\Api;

/**
 * Daňový vztah hodnoty zákaznické volby k hlavnímu produktu.
 *
 * Role popisuje obchodní vztah, nikoliv sazbu ani daňovou třídu.
 */
enum CustomerOptionTaxSupplyRole: string
{
    case Unclassified = 'UNCLASSIFIED';
    case AncillaryToMain = 'ANCILLARY_TO_MAIN';
    case CompositeComponent = 'COMPOSITE_COMPONENT';
    case IndependentSupply = 'INDEPENDENT_SUPPLY';
}
