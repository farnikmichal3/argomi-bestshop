<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

use App\Modules\Market\Api\Dto\MarketContext;

/** Mění přiřazení registrací výhradně na konceptu profilu. */
interface TaxProfileRegistrationWriter
{
    public function assign(
        MarketContext $marketContext,
        string $profileCode,
        int $versionNo,
        string $registrationPublicId,
        TaxRegistrationUsage $usage,
        int $adminUserId,
    ): void;

    public function unassign(
        MarketContext $marketContext,
        string $profileCode,
        int $versionNo,
        string $registrationPublicId,
        TaxRegistrationUsage $usage,
        int $adminUserId,
    ): void;
}
