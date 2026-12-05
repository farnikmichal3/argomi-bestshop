<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api\Dto;

/** Výsledek kontroly klasifikace; nejde o sazbu ani právní kvalifikaci plnění. */
final readonly class TaxableSupplyGroupAssessment
{
    /**
     * @param list<int> $unclassifiedOptionValueIds
     * @param list<int> $compositeOptionValueIds
     */
    public function __construct(
        public array $unclassifiedOptionValueIds,
        public array $compositeOptionValueIds,
    ) {}

    public function hasCompleteRelationshipClassification(): bool
    {
        return $this->unclassifiedOptionValueIds === []
            && $this->compositeOptionValueIds === [];
    }

    public function requiresManualReview(): bool
    {
        return $this->compositeOptionValueIds !== [];
    }
}
