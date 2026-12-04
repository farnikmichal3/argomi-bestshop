<?php

declare(strict_types=1);

namespace App\Modules\Tax\Domain;

use DomainException;

/**
 * Registrace se stejnou identitou již existuje.
 *
 * Zpráva záměrně neobsahuje ani část daňového identifikátoru.
 */
final class TaxRegistrationAlreadyExists extends DomainException
{
    public function __construct()
    {
        parent::__construct('Daňová registrace se stejnou identitou již existuje.');
    }
}
