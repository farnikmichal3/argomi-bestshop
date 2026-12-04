<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api\Dto;

use DateTimeImmutable;
use InvalidArgumentException;

/** Bezpečný výsledek zápisu konceptu profilu bez interních databázových ID. */
final readonly class TaxProfileDraft
{
    public function __construct(
        public string $profileCode,
        public string $scenarioCode,
        public string $name,
        public int $versionNo,
        public bool $isEnabled,
        public DateTimeImmutable $effectiveFrom,
        public string $changeReason,
    ) {
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9_.-]{0,63}\z/', $this->profileCode) !== 1) {
            throw new InvalidArgumentException('Kód daňového profilu nemá platný formát.');
        }

        if (preg_match('/\A[A-Z][A-Z0-9_]{0,63}\z/', $this->scenarioCode) !== 1) {
            throw new InvalidArgumentException('Kód daňového scénáře nemá platný formát.');
        }

        if (trim($this->name) === '' || mb_strlen($this->name) > 120) {
            throw new InvalidArgumentException('Název daňového profilu musí mít 1 až 120 znaků.');
        }

        if ($this->versionNo < 1) {
            throw new InvalidArgumentException('Číslo verze daňového profilu musí být kladné.');
        }

        if (trim($this->changeReason) === '' || mb_strlen($this->changeReason) > 500) {
            throw new InvalidArgumentException('Důvod změny musí mít 1 až 500 znaků.');
        }
    }
}
