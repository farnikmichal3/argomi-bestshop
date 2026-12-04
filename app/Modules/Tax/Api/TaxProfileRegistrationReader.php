<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

use App\Modules\Tax\Api\Dto\TaxProfileRegistration;

/** Bezpečné čtení registrací přiřazených k verzi daňového profilu. */
interface TaxProfileRegistrationReader
{
    /**
     * Vrátí přiřazené registrace včetně stavu ověření a časové platnosti.
     *
     * Identifikátory registrací se přes tento kontrakt nikdy nezpřístupňují.
     *
     * @return list<TaxProfileRegistration>
     */
    public function findForProfileVersion(int $profileVersionId): array;
}
