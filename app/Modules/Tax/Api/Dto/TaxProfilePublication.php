<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api\Dto;

use DateTimeImmutable;
use InvalidArgumentException;

/** Bezpečný doklad publikace bez interních databázových identifikátorů. */
final readonly class TaxProfilePublication
{
    public function __construct(
        public string $profileCode,
        public int $versionNo,
        public DateTimeImmutable $effectiveFrom,
        public DateTimeImmutable $publishedAt,
        public bool $isEnabled,
    ) {
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9_.-]{0,63}\z/', $this->profileCode) !== 1) {
            throw new InvalidArgumentException('Kód daňového profilu nemá platný formát.');
        }

        if ($this->versionNo < 1) {
            throw new InvalidArgumentException('Číslo verze daňového profilu musí být kladné.');
        }

        $this->effectiveFrom = $this->effectiveFrom->setTime(0, 0);
    }
}
