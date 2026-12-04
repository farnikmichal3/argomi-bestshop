<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Tax\Api\Dto\TaxProfilePublicationValidation;

/** Čte validační bránu konceptu; publikaci samotnou neprovádí. */
interface TaxProfilePublicationValidator
{
    public function validateDraft(
        MarketContext $marketContext,
        string $profileCode,
        int $versionNo,
    ): TaxProfilePublicationValidation;
}
