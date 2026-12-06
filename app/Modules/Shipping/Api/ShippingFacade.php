<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Api;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Shipping\Api\Dto\FreeShippingThresholdAssessment;
use App\Modules\Shipping\Api\Dto\ShippingMethodPrice;
use App\Modules\Shipping\Api\Dto\ShippingMethod;
use App\Modules\Shipping\Application\ShippingFreeShippingThresholdService;
use App\Shared\Domain\Money\Money;

/**
 * Veřejná vstupní fasáda modulu Shipping.
 *
 * Ostatní moduly používají tuto hranici místo interní persistence.
 */
final readonly class ShippingFacade
{
    public function __construct(
        private ShippingMethodPriceReader $shippingMethodPriceReader,
        private ShippingMethodReader $shippingMethodReader,
        private ShippingMethodPriceWriter $shippingMethodPriceWriter,
        private ShippingFreeShippingThresholdService $freeShippingThresholdService,
    ) {}

    /** @return list<ShippingMethod> */
    public function findActiveMethods(string $locale): array
    {
        return $this->shippingMethodReader->findActiveMethods($locale);
    }

    /**
     * Vrátí přesnou cenu aktivního způsobu dopravy.
     *
     * @throws ShippingMethodUnavailableException Pokud způsob dopravy není aktivní.
     * @throws ShippingPriceUnavailableException Pokud cena pro přesný trh a měnu chybí.
     */
    public function findMethodPrice(int $shippingMethodId, MarketContext $marketContext): ShippingMethodPrice
    {
        return $this->shippingMethodPriceReader->findPrice($shippingMethodId, $marketContext);
    }

    /**
     * Vyhodnotí hranici dopravy zdarma nad explicitně předaným způsobilým součtem.
     *
     * @throws ShippingMethodUnavailableException Pokud způsob dopravy není aktivní.
     * @throws ShippingPriceUnavailableException Pokud přesná cena pro trh a měnu chybí.
     * @throws \App\Shared\Domain\Money\CurrencyMismatchException Pokud se měna součtu liší od měny trhu.
     */
    public function evaluateFreeShippingThreshold(
        int $shippingMethodId,
        MarketContext $marketContext,
        Money $eligibleSubtotal,
    ): FreeShippingThresholdAssessment {
        return $this->freeShippingThresholdService->evaluate(
            $shippingMethodId,
            $marketContext,
            $eligibleSubtotal,
        );
    }

    /**
     * Uloží cenu a hranici dopravy zdarma včetně auditní historie.
     *
     * @throws ShippingMethodUnavailableException Pokud způsob dopravy není aktivní.
     * @throws \InvalidArgumentException Pokud aktér nemá oprávnění nebo je vstup neplatný.
     */
    public function saveMethodPrice(
        int $shippingMethodId,
        MarketContext $marketContext,
        int $amountMinor,
        bool $taxIncluded,
        ?int $freeFromMinor,
        int $adminUserId,
        ?string $note = null,
    ): ShippingMethodPrice {
        return $this->shippingMethodPriceWriter->saveMethodPrice(
            $shippingMethodId,
            $marketContext,
            $amountMinor,
            $taxIncluded,
            $freeFromMinor,
            $adminUserId,
            $note,
        );
    }
}
