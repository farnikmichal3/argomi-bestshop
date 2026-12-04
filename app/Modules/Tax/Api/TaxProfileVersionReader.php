<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Tax\Api\Dto\TaxProfileVersion;
use DateTimeImmutable;

/** Čte jedinou publikovanou a účinnou verzi profilu pro explicitní trh a scénář. */
interface TaxProfileVersionReader
{
    /** Vrátí účinnou povolenou verzi; při chybějícím nebo vypnutém profilu vrací null. */
    public function findEffective(
        MarketContext $marketContext,
        string $scenarioCode,
        DateTimeImmutable $effectiveDate,
    ): ?TaxProfileVersion;
}
