<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Api;

/** Server-side oprávnění pro čtení a správu skladu. */
interface InventoryPermission
{
    public function canView(): bool;

    public function canManage(): bool;
}
