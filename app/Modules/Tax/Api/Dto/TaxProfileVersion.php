<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api\Dto;

use DateTimeImmutable;
use InvalidArgumentException;

/** Neměnný veřejný snapshot publikované a účinné verze daňového profilu. */
final readonly class TaxProfileVersion
{
    public function __construct(
        public string $profileCode,
        public string $scenarioCode,
        public int $versionNo,
        public DateTimeImmutable $effectiveFrom,
        public ?DateTimeImmutable $effectiveTo,
    ) {
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9_.-]{0,63}\z/', $profileCode) !== 1) {
            throw new InvalidArgumentException('Kód daňového profilu nemá platný formát.');
        }

        if (preg_match('/\A[A-Z][A-Z0-9_]{0,63}\z/', $scenarioCode) !== 1) {
            throw new InvalidArgumentException('Kód daňového scénáře nemá platný formát.');
        }

        if ($versionNo < 1) {
            throw new InvalidArgumentException('Číslo verze daňového profilu musí být kladné.');
        }

        if ($effectiveFrom->format('H:i:s.u') !== '00:00:00.000000') {
            throw new InvalidArgumentException('Začátek účinnosti musí být kalendářní datum.');
        }

        if (
            $effectiveTo !== null
            && (
                $effectiveTo->format('H:i:s.u') !== '00:00:00.000000'
                || $effectiveTo->format('Y-m-d') < $effectiveFrom->format('Y-m-d')
            )
        ) {
            throw new InvalidArgumentException('Konec účinnosti musí být datum a nesmí předcházet začátku.');
        }
    }
}
