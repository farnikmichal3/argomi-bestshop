<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application;

/** Vyhodnocuje stabilní role Pricing nezávisle na autentizačním adaptéru. */
final class PricingPermissionResolver
{
    private const VIEW_ROLES = [
        'admin',
        'pricing_viewer',
        'pricing_manager',
    ];

    private const MANAGE_ROLES = [
        'admin',
        'pricing_manager',
    ];

    /**
     * @param list<string> $roles
     */
    public function canView(bool $authenticated, array $roles): bool
    {
        return $authenticated && array_intersect(self::VIEW_ROLES, $roles) !== [];
    }

    /**
     * @param list<string> $roles
     */
    public function canManage(bool $authenticated, array $roles): bool
    {
        return $authenticated && array_intersect(self::MANAGE_ROLES, $roles) !== [];
    }
}
