<?php

declare(strict_types=1);

namespace App\Modules\Tax\Domain;

/** Politika registrací deklarovaná verzí scénářových pravidel. */
enum TaxScenarioRegistrationPolicy: string
{
    case None = 'NONE';
    case Optional = 'OPTIONAL';
    case Required = 'REQUIRED';
}
