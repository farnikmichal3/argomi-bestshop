<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Tax\Api\Dto\TaxProfileOverview;

/** Bezpečné čtení daňových profilů a jejich verzí pro konkrétní obchodní trh. */
interface TaxProfileOverviewReader
{
    /** @return list<TaxProfileOverview> */
    public function findForMarket(MarketContext $marketContext): array;
}
