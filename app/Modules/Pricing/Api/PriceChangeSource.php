<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api;

/** Původ změny cenového záznamu ukládaný do neměnné historie. */
enum PriceChangeSource: string
{
    case Initial = 'initial';
    case Manual = 'manual';
    case Promotion = 'promotion';
    case Import = 'import';
    case System = 'system';
}
