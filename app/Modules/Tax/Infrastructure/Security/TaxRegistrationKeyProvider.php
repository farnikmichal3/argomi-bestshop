<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Security;

/**
 * Poskytuje key ring bez zpřístupnění zdroje tajemství aplikační logice.
 */
interface TaxRegistrationKeyProvider
{
    public function getKeyRing(): TaxRegistrationKeyRing;
}
