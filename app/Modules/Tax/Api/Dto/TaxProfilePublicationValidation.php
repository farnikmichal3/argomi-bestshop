<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api\Dto;

use InvalidArgumentException;

/** Bezpečný výsledek publikační validace bez interních databázových ID. */
final readonly class TaxProfilePublicationValidation
{
    /** @param list<string> $blockingIssues */
    public function __construct(
        public string $profileCode,
        public int $versionNo,
        public array $blockingIssues,
    ) {
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9_.-]{0,63}\z/', $this->profileCode) !== 1) {
            throw new InvalidArgumentException('Kód daňového profilu nemá platný formát.');
        }

        if ($this->versionNo < 1) {
            throw new InvalidArgumentException('Číslo verze daňového profilu musí být kladné.');
        }

        foreach ($this->blockingIssues as $issue) {
            if (!is_string($issue) || preg_match('/\A[A-Z][A-Z0-9_]{0,63}\z/', $issue) !== 1) {
                throw new InvalidArgumentException('Kód validační překážky nemá platný formát.');
            }
        }
    }

    public function canPublish(): bool
    {
        return $this->blockingIssues === [];
    }
}
