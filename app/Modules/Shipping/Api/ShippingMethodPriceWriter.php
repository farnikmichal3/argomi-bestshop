<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Api;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Shipping\Api\Dto\ShippingMethodPrice;

/** Veřejný zapisovací kontrakt cen dopravy pro explicitní tržní kontext. */
interface ShippingMethodPriceWriter
{
    /**
     * Uloží cenu a případnou hranici dopravy zdarma.
     *
     * Změna aktuální ceny a append-only auditní záznam jsou atomické.
     * Částky se předávají v minor units, nikoliv jako desetinné float.
     *
     * @throws ShippingMethodUnavailableException Pokud metoda neexistuje nebo není aktivní.
     * @throws \InvalidArgumentException Pokud je kontext, částka nebo aktér neplatný.
     */
    public function saveMethodPrice(
        int $shippingMethodId,
        MarketContext $marketContext,
        int $amountMinor,
        bool $taxIncluded,
        ?int $freeFromMinor,
        int $adminUserId,
        ?string $note = null,
    ): ShippingMethodPrice;
}
