<?php

declare(strict_types=1);

namespace App\Modules\Tax\Domain;

/**
 * Výsledek kontroly úplnosti vstupu. Nejde o výsledek výpočtu ani právní
 * klasifikaci; pouze určuje, zda lze pokračovat bez ručního posouzení.
 */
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

    public function canProceedAutomatically(): bool
    {
        return $this->unclassifiedOptionValueIds === []
            && $this->compositeOptionValueIds === [];
    }

    public function requiresManualReview(): bool
    {
        return $this->compositeOptionValueIds !== [];
    }
}
