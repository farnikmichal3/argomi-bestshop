<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Tax\Api\Dto\TaxProfileDraft;
use DateTimeImmutable;

/** Zápis výhradně upravitelných konceptů daňových profilů. */
interface TaxProfileDraftWriter
{
    public function createDraftProfile(
        MarketContext $marketContext,
        string $profileCode,
        string $scenarioCode,
        string $name,
        DateTimeImmutable $effectiveFrom,
        string $changeReason,
        int $adminUserId,
        bool $isEnabled = true,
    ): TaxProfileDraft;

    public function createDraftVersion(
        MarketContext $marketContext,
        string $profileCode,
        DateTimeImmutable $effectiveFrom,
        string $changeReason,
        int $adminUserId,
        bool $isEnabled = true,
    ): TaxProfileDraft;

    public function updateDraftVersion(
        MarketContext $marketContext,
        string $profileCode,
        int $versionNo,
        DateTimeImmutable $effectiveFrom,
        string $changeReason,
        int $adminUserId,
        bool $isEnabled,
    ): TaxProfileDraft;
}
