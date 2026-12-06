<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api;

/** Server-side oprávnění pro čtení a správu cenových záznamů. */
interface PricingPermission
{
    public function canView(): bool;

    public function canManage(): bool;
}
