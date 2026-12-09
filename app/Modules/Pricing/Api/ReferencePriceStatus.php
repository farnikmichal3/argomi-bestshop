<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api;

/** Bezpečný výsledek historického posouzení referenční ceny. */
enum ReferencePriceStatus: string
{
    case Automatic = 'AUTOMATIC';
    case ManualReview = 'MANUAL_REVIEW';
    case Rejected = 'REJECTED';
}
