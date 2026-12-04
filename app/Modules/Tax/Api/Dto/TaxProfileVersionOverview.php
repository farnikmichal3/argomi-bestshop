<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api\Dto;

use DateTimeImmutable;
use InvalidArgumentException;

/** Bezpečný administrační přehled verze profilu bez interních databázových ID. */
final readonly class TaxProfileVersionOverview
{
    public function __construct(
        public int $versionNo,
        public string $status,
        public bool $isEnabled,
        public ?DateTimeImmutable $effectiveFrom,
        public ?string $changeReason,
        public ?DateTimeImmutable $publishedAt,
    ) {
        if ($this->versionNo < 1) {
            throw new InvalidArgumentException('Číslo verze daňového profilu musí být kladné.');
        }

        if (!in_array($this->status, ['DRAFT', 'PUBLISHED'], true)) {
            throw new InvalidArgumentException('Verze daňového profilu má neplatný stav.');
        }

        if (($this->status === 'PUBLISHED') !== ($this->effectiveFrom !== null && $this->publishedAt !== null)) {
            throw new InvalidArgumentException('Publikovaná verze musí mít datum účinnosti a publikování.');
        }

        if ($this->status === 'DRAFT' && $this->publishedAt !== null) {
            throw new InvalidArgumentException('Koncept profilu nesmí mít čas publikování.');
        }

        if ($this->changeReason !== null && trim($this->changeReason) === '') {
            throw new InvalidArgumentException('Důvod změny nesmí být prázdný.');
        }
    }
}
