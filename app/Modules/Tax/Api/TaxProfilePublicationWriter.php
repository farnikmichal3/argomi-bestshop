<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Tax\Api\Dto\TaxProfilePublication;

/** Publikuje výhradně validovaný koncept a zaznamená potvrzujícího administrátora. */
interface TaxProfilePublicationWriter
{
    public function publishDraft(
        MarketContext $marketContext,
        string $profileCode,
        int $versionNo,
        int $adminUserId,
    ): TaxProfilePublication;
}
