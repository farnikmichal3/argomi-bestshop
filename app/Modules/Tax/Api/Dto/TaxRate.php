<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api\Dto;

use App\Shared\Domain\Percentage\Percentage;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Neměnný snapshot sazby DPH platné pro daňovou třídu, zemi a interval.
 *
 * validTo je včetně uvedeného dne; null znamená neomezenou platnost.
 */
final readonly class TaxRate
{
    public function __construct(
        public int $id,
        public int $taxClassId,
        public string $countryCode,
        public Percentage $rate,
        public DateTimeImmutable $validFrom,
        public ?DateTimeImmutable $validTo,
    ) {
        if ($id < 1 || $taxClassId < 1) {
            throw new InvalidArgumentException('Daňová sazba vyžaduje platná ID sazby a daňové třídy.');
        }

        if (preg_match('/\A[A-Z]{2}\z/', $countryCode) !== 1) {
            throw new InvalidArgumentException('Kód země musí být dvoupísmenný ISO kód ve velkých písmenech.');
        }

        if ($rate->toBasisPoints() < 0) {
            throw new InvalidArgumentException('Daňová sazba nesmí být záporná.');
        }

        if (
            $validTo !== null
            && $validTo->format('Y-m-d') < $validFrom->format('Y-m-d')
        ) {
            throw new InvalidArgumentException('Konec platnosti daňové sazby nesmí předcházet jejímu začátku.');
        }
    }

    /** Ověří, zda sazba platí včetně obou hranic intervalu. */
    public function isEffectiveOn(DateTimeImmutable $date): bool
    {
        $day = $date->format('Y-m-d');

        return $day >= $this->validFrom->format('Y-m-d')
            && ($this->validTo === null || $day <= $this->validTo->format('Y-m-d'));
    }
}
