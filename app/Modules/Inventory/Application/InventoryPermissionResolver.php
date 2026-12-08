<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

/** Vyhodnocuje stabilní role Inventory nezávisle na autentizačním adaptéru. */
final class InventoryPermissionResolver
{
    private const VIEW_ROLES = [
        'admin',
        'inventory_viewer',
        'inventory_manager',
    ];

    private const MANAGE_ROLES = [
        'admin',
        'inventory_manager',
    ];

    /** @param list<string> $roles */
    public function canView(bool $authenticated, array $roles): bool
    {
        return $authenticated && array_intersect(self::VIEW_ROLES, $roles) !== [];
    }

    /** @param list<string> $roles */
    public function canManage(bool $authenticated, array $roles): bool
    {
        return $authenticated && array_intersect(self::MANAGE_ROLES, $roles) !== [];
    }
}
