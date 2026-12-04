<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

/** Účel, pro který je registrace přiřazena k publikované verzi daňového profilu. */
enum TaxRegistrationUsage: string
{
    case SellerVat = 'SELLER_VAT';
    case OssIdentification = 'OSS_IDENTIFICATION';
    case Intermediary = 'INTERMEDIARY';
    case FiscalRepresentative = 'FISCAL_REPRESENTATIVE';
}
