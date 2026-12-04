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
        public ?int $scenarioRuleSetVersionNo = null,
    ) {
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9_.-]{0,63}\z/', $this->profileCode) !== 1) {
            throw new InvalidArgumentException('Kód daňového profilu nemá platný formát.');
        }

        if ($this->versionNo < 1) {
            throw new InvalidArgumentException('Číslo verze daňového profilu musí být kladné.');
        }

        if ($this->scenarioRuleSetVersionNo !== null && $this->scenarioRuleSetVersionNo < 1) {
            throw new InvalidArgumentException('Verze scénářových pravidel musí být kladná.');
        }

        foreach ($this->blockingIssues as $issue) {
            if (preg_match('/\A[A-Z][A-Z0-9_]{0,63}\z/', $issue) !== 1) {
                throw new InvalidArgumentException('Kód validační překážky nemá platný formát.');
            }
        }
    }

    public function canPublish(): bool
    {
        return $this->blockingIssues === [];
    }
}
