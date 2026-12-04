<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Security;

use App\Modules\Tax\Api\TaxPermission;
use App\Modules\Tax\Application\TaxPermissionResolver;
use Nette\Security\User;

/** Adaptuje ověřené role Nette Security na oprávnění modulu Tax. */
final readonly class TaxPermissionService implements TaxPermission
{
    public function __construct(
        private User $user,
        private TaxPermissionResolver $resolver,
    ) {}

    public function canView(): bool
    {
        return $this->resolver->canView($this->user->isLoggedIn(), $this->user->getRoles());
    }

    public function canManage(): bool
    {
        return $this->resolver->canManage($this->user->isLoggedIn(), $this->user->getRoles());
    }

    public function canRevealIdentifiers(): bool
    {
        return $this->resolver->canRevealIdentifiers($this->user->isLoggedIn(), $this->user->getRoles());
    }
}
