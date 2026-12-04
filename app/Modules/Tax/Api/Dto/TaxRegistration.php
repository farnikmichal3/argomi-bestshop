<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api\Dto;

use DateTimeImmutable;

/**
 * Bezpečný veřejný přehled registrace bez citlivého identifikátoru.
 */
final readonly class TaxRegistration
{
    public function __construct(
        public string $publicId,
        public string $schemeCode,
        public string $issuingCountryCode,
        public DateTimeImmutable $validFrom,
        public string $verificationStatus,
        public string $encryptionKeyVersion,
        public string $blindIndexKeyVersion,
    ) {}
}
