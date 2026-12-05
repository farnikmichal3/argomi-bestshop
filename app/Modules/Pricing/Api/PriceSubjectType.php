<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api;

/**
 * Typ cenové položky, pro kterou chybí cena v požadovaném kontextu.
 */
enum PriceSubjectType: string
{
    case VARIANT = 'VARIANT';
    case CUSTOMER_OPTION_VALUE = 'CUSTOMER_OPTION_VALUE';
}
