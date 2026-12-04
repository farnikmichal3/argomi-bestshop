<?php

declare(strict_types=1);

namespace App\\Modules\\Tax\\Api;

use App\\Modules\\Tax\\Api\\Dto\\TaxRegistrationOverview;

/** Bezpečné čtení metadat registrací pro administrační výběry. */
interface TaxRegistrationCatalogReader
{
    /** @return list<TaxRegistrationOverview> */
    public function findAll(): array;
}
