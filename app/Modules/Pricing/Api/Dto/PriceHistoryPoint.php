<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api\Dto;

use App\Modules\Pricing\Api\PriceSubjectType;
use App\Shared\Domain\Money\Money;
use DateTimeImmutable;
use InvalidArgumentException;

/** Neměnný historický cenový bod jedné složky konfigurace. */
final readonly class PriceHistoryPoint
{
    public function __construct(
        public PriceSubjectType $subjectType,
        public int $subjectId,
        public Money $amount,
        public bool $taxIncluded,
        public DateTimeImmutable $effectiveAt,
    ) {
        if ($subjectId < 1) {
            throw new InvalidArgumentException('ID cenové položky musí být kladné.');
        }
    }
}
