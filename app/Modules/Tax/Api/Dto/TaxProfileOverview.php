<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api\Dto;

use InvalidArgumentException;

/** Bezpečný přehled profilu a jeho verzí pro administrační rozhraní. */
final readonly class TaxProfileOverview
{
    /** @param list<TaxProfileVersionOverview> $versions */
    public function __construct(
        public string $profileCode,
        public string $scenarioCode,
        public string $name,
        public array $versions,
    ) {
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9_.-]{0,63}\z/', $this->profileCode) !== 1) {
            throw new InvalidArgumentException('Kód daňového profilu nemá platný formát.');
        }

        if (preg_match('/\A[A-Z][A-Z0-9_]{0,63}\z/', $this->scenarioCode) !== 1) {
            throw new InvalidArgumentException('Kód daňového scénáře nemá platný formát.');
        }

        if (trim($this->name) === '') {
            throw new InvalidArgumentException('Název daňového profilu nesmí být prázdný.');
        }

        foreach ($this->versions as $version) {
            if (!$version instanceof TaxProfileVersionOverview) {
                throw new InvalidArgumentException('Přehled profilu obsahuje neplatnou verzi.');
            }
        }
    }
}
