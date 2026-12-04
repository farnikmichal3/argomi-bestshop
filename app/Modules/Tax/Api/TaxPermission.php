<?php

declare(strict_types=1);

namespace App\\Modules\\Tax\\Api;

/** Server-side oprávnění pro administrační správu daňových profilů. */
interface TaxPermission
{
    public function canView(): bool;

    public function canManage(): bool;
}
