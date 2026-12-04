<?php

declare(strict_types=1);

namespace App\\Modules\\Tax\\Infrastructure\\Security;

use App\\Modules\\Tax\\Api\\TaxPermission;
use Nette\\Security\\User;

/** Vyhodnocuje daňová oprávnění výhradně z ověřené identity Nette Security. */
final readonly class TaxPermissionService implements TaxPermission
{
    private const VIEW_ROLES = ['admin', 'tax_viewer', 'tax_manager'];
    private const MANAGE_ROLES = ['admin', 'tax_manager'];

    public function __construct(private User $user) {}

    public function canView(): bool
    {
        return $this->user->isLoggedIn()
            && array_intersect(self::VIEW_ROLES, $this->user->getRoles()) !== [];
    }

    public function canManage(): bool
    {
        return $this->user->isLoggedIn()
            && array_intersect(self::MANAGE_ROLES, $this->user->getRoles()) !== [];
    }
}
