<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

use App\Modules\Tax\Api\Dto\TaxRegistration;
use DateTimeImmutable;

/**
 * Zapisuje daňovou registraci bez zveřejnění jejího plaintext identifikátoru.
 */
interface TaxRegistrationWriter
{
    /**
     * Uloží již normalizovaný identifikátor; plaintext nesmí opustit tuto operaci.
     *
     * @throws \App\Modules\Tax\Domain\TaxRegistrationAlreadyExists
     */
    public function register(
        string $schemeCode,
        string $issuingCountryCode,
        string $normalizedIdentifier,
        DateTimeImmutable $validFrom,
    ): TaxRegistration;
}
