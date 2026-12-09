<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Pricing\Api\ReferencePriceChannel;
use App\Modules\Pricing\Api\ReferencePricePolicyReader;

/**
 * Bez uložené a právně ověřené politiky nepovolí automatické zveřejnění.
 *
 * Konkrétní tržní/sortimentní politika bude napojena až po odborném ověření;
 * výchozí stav je vždy ruční posouzení.
 */
final readonly class ReferencePricePolicyService implements ReferencePricePolicyReader
{
    /** @param list<int> $selectedOptionValueIds */
    public function isLegalReferenceUnitVerified(
        int $productVariantId,
        array $selectedOptionValueIds,
        MarketContext $marketContext,
        ReferencePriceChannel $channel,
    ): bool {
        return false;
    }
}
