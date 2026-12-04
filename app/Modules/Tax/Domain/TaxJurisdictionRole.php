<?php

declare(strict_types=1);

namespace App\Modules\Tax\Domain;

/** Význam jurisdikce v rámci konkrétního scénáře. */
enum TaxJurisdictionRole: string
{
    case Taxing = 'TAXING';
    case Dispatch = 'DISPATCH';
    case Arrival = 'ARRIVAL';
    case SellerEstablishment = 'SELLER_ESTABLISHMENT';
    case Customer = 'CUSTOMER';
}
