<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Api\Dto;

/**
 * Jednoznačný výsledek vyhodnocení hranice dopravy zdarma.
 */
enum FreeShippingThresholdStatus: string
{
    /** Hranice dopravy zdarma není pro danou cenu nakonfigurována. */
    case NOT_CONFIGURED = 'not_configured';

    /** Způsobilý součet zatím nedosáhl nakonfigurované hranice. */
    case NOT_REACHED = 'not_reached';

    /** Způsobilý součet dosáhl hranice nebo ji překročil. */
    case REACHED = 'reached';
}
