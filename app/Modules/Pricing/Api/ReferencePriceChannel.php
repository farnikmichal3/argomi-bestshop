<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api;

/** Prodejní kanál podporovaný referenční cenou ve verzi 1. */
enum ReferencePriceChannel: string
{
    case Storefront = 'storefront';
}
