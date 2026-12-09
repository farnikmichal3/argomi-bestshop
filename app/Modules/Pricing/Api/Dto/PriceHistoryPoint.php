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
        public int $historyRecordId,
        public PriceSubjectType $subjectType,
        public int $subjectId,
        public Money $amount,
        public bool $taxIncluded,
        public DateTimeImmutable $effectiveAt,
    ) {
        if ($historyRecordId < 1 || $subjectId < 1) {
            throw new InvalidArgumentException('ID historického cenového záznamu musí být kladné.');
        }
    }
}
