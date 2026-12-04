<?php

declare(strict_types=1);

namespace App\Modules\Tax\Application;

/** Vyhodnocuje stabilní role Tax nezávisle na autentizačním adaptéru. */
final class TaxPermissionResolver
{
    private const VIEW_ROLES = [
        'admin',
        'tax_viewer',
        'tax_manager',
    ];

    private const MANAGE_ROLES = [
        'admin',
        'tax_manager',
    ];

    private const REVEAL_IDENTIFIER_ROLES = [
        'tax_identifier_revealer',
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

    /**
     * Oprávnění není automaticky součástí role admin ani tax_manager.
     *
     * @param list<string> $roles
     */
    public function canRevealIdentifiers(bool $authenticated, array $roles): bool
    {
        return $authenticated && array_intersect(self::REVEAL_IDENTIFIER_ROLES, $roles) !== [];
    }
}
