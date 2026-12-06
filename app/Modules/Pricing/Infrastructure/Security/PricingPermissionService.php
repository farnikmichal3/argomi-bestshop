<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Infrastructure\Security;

use App\Modules\Pricing\Api\PricingPermission;
use App\Modules\Pricing\Application\PricingPermissionResolver;
use Nette\Security\User;

/** Adaptuje ověřené role Nette Security na oprávnění modulu Pricing. */
final readonly class PricingPermissionService implements PricingPermission
{
    public function __construct(
        private User $user,
        private PricingPermissionResolver $resolver,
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
