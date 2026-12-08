<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Security;

use App\Modules\Inventory\Api\InventoryPermission;
use App\Modules\Inventory\Application\InventoryPermissionResolver;
use Nette\Security\User;

/** Adaptuje ověřené role Nette Security na oprávnění modulu Inventory. */
final readonly class InventoryPermissionService implements InventoryPermission
{
    public function __construct(
        private User $user,
        private InventoryPermissionResolver $resolver,
    ) {}

    public function canView(): bool
    {
        return $this->resolver->canView($this->user->isLoggedIn(), $this->user->getRoles());
    }

    public function canManage(): bool
    {
        return $this->resolver->canManage($this->user->isLoggedIn(), $this->user->getRoles());
    }
}
