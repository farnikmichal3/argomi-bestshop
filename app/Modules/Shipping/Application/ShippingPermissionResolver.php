<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Application;

/** Vyhodnocuje stabilní oprávnění Shipping nezávisle na autentizačním adaptéru. */
final class ShippingPermissionResolver
{
    private const MANAGE_ROLES = [
        'admin',
        'shipping_manager',
    ];

    /** @param list<string> $roles */
    public function canView(bool $authenticated, array $roles): bool
    {
        return $authenticated && array_intersect(self::MANAGE_ROLES, $roles) !== [];
    }

    /** @param list<string> $roles */
    public function canManage(bool $authenticated, array $roles): bool
    {
        return $authenticated && array_intersect(self::MANAGE_ROLES, $roles) !== [];
    }
}
