<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api\Dto;

use App\Modules\Tax\Api\TaxRegistrationUsage;
use App\Modules\Tax\Api\TaxRegistrationVerificationStatus;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Bezpečná metadata přiřazení registrace k verzi daňového profilu.
 *
 * Neobsahuje identifikátor registrace, ciphertext, nonce ani blind index.
 */
final readonly class TaxProfileRegistration
{
    public function __construct(
        public string $registrationPublicId,
        public string $schemeCode,
        public string $issuingCountryCode,
        public TaxRegistrationUsage $usage,
        public DateTimeImmutable $validFrom,
        public ?DateTimeImmutable $validTo,
        public TaxRegistrationVerificationStatus $verificationStatus,
        public ?DateTimeImmutable $verifiedAt,
    ) {
        if (preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/', $registrationPublicId) !== 1) {
            throw new InvalidArgumentException('Veřejné ID daňové registrace musí být kanonický ULID.');
        }

        if (preg_match('/\A[A-Z0-9][A-Z0-9_.-]{0,31}\z/', $schemeCode) !== 1) {
            throw new InvalidArgumentException('Kód registračního schématu nemá platný formát.');
        }

        if (preg_match('/\A[A-Z]{2}\z/', $issuingCountryCode) !== 1) {
            throw new InvalidArgumentException('Vydávající země musí být dvoupísmenný ISO kód.');
        }

        $validFromDay = $validFrom->format('Y-m-d');
        if ($validFrom->format('H:i:s.u') !== '00:00:00.000000') {
            throw new InvalidArgumentException('Začátek platnosti registrace musí být kalendářní datum.');
        }

        if ($validTo !== null) {
            if ($validTo->format('H:i:s.u') !== '00:00:00.000000' || $validTo->format('Y-m-d') < $validFromDay) {
                throw new InvalidArgumentException('Konec platnosti musí být datum a nesmí předcházet začátku.');
            }
        }

        if (($verificationStatus === TaxRegistrationVerificationStatus::Verified) !== ($verifiedAt !== null)) {
            throw new InvalidArgumentException('Čas ověření musí být uveden právě u ověřené registrace.');
        }
    }
}
