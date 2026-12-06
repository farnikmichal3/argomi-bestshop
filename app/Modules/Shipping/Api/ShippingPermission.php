<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Api;

/** Server-side oprávnění pro administrační ceník dopravy. */
interface ShippingPermission
{
    public function canView(): bool;

    public function canManage(): bool;
}
