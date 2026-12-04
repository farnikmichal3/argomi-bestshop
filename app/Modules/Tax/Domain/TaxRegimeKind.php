<?php

declare(strict_types=1);

namespace App\Modules\Tax\Domain;

/** Typ právního daňového režimu; konkrétní kódy jsou vedeny v katalogu. */
enum TaxRegimeKind: string
{
    case DomesticStandard = 'DOMESTIC_STANDARD';
    case OssUnion = 'OSS_UNION';
    case IntraCommunitySupply = 'INTRA_COMMUNITY_SUPPLY';
    case ReverseCharge = 'REVERSE_CHARGE';
    case Other = 'OTHER';
}
