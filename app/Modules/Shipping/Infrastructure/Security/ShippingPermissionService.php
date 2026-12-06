<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Infrastructure\Security;

use App\Modules\Shipping\Api\ShippingPermission;
use App\Modules\Shipping\Application\ShippingPermissionResolver;
use Nette\Security\User;

/** Adaptuje ověřené role Nette Security na oprávnění modulu Shipping. */
final readonly class ShippingPermissionService implements ShippingPermission
{
    public function __construct(
        private User $user,
        private ShippingPermissionResolver $resolver,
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
