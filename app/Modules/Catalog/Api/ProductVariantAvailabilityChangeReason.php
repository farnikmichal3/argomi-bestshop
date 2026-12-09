<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Api;

/** Důvod změny historického stavu veřejné dostupnosti varianty. */
enum ProductVariantAvailabilityChangeReason: string
{
    case Baseline = 'baseline';
    case ProductActivated = 'product_activated';
    case ProductDeactivated = 'product_deactivated';
    case ProductArchived = 'product_archived';
    case VariantCreated = 'variant_created';
    case VariantActivated = 'variant_activated';
    case VariantDeactivated = 'variant_deactivated';
}
