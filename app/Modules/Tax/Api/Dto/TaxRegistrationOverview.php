<?php

declare(strict_types=1);

namespace App\\Modules\\Tax\\Api\\Dto;

use App\\Modules\\Tax\\Api\\TaxRegistrationVerificationStatus;
use DateTimeImmutable;
use InvalidArgumentException;

/** Bezpečný přehled registrace pro administrační výběry bez citlivých údajů. */
final readonly class TaxRegistrationOverview
{
    public function __construct(
        public string $publicId,
        public string $schemeCode,
        public string $issuingCountryCode,
        public DateTimeImmutable $validFrom,
        public ?DateTimeImmutable $validTo,
        public TaxRegistrationVerificationStatus $verificationStatus,
        public ?DateTimeImmutable $verifiedAt,
    ) {
        if (preg_match('/\\A[0-7][0-9A-HJKMNP-TV-Z]{25}\\z/', $publicId) !== 1) {
            throw new InvalidArgumentException('Veřejné ID daňové registrace musí být kanonický ULID.');
        }

        if (preg_match('/\\A[A-Z0-9][A-Z0-9_.-]{0,31}\\z/', $schemeCode) !== 1
            || preg_match('/\\A[A-Z]{2}\\z/', $issuingCountryCode) !== 1) {
            throw new InvalidArgumentException('Daňová registrace obsahuje neplatné schéma nebo zemi.');
        }

        if ($validTo !== null && $validTo < $validFrom) {
            throw new InvalidArgumentException('Konec platnosti registrace nesmí předcházet začátku.');
        }

        if (($verificationStatus === TaxRegistrationVerificationStatus::Verified) !== ($verifiedAt !== null)) {
            throw new InvalidArgumentException('Čas ověření musí být uveden právě u ověřené registrace.');
        }
    }
}
