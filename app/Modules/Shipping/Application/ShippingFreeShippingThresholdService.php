<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Application;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Shipping\Api\Dto\FreeShippingThresholdAssessment;
use App\Modules\Shipping\Api\Dto\FreeShippingThresholdStatus;
use App\Modules\Shipping\Api\ShippingMethodPriceReader;
use App\Shared\Domain\Money\Money;
use InvalidArgumentException;

/**
 * Vyhodnocuje hranici dopravy zdarma nad explicitním způsobilým součtem.
 *
 * Služba sama nepočítá položky objednávky ani neurčuje, které částky jsou
 * do hranice započitatelné. To musí dodat volající vrstva.
 */
final readonly class ShippingFreeShippingThresholdService
{
    public function __construct(private ShippingMethodPriceReader $priceReader) {}

    /**
     * @throws \App\Modules\Shipping\Api\ShippingMethodUnavailableException
     * @throws \App\Modules\Shipping\Api\ShippingPriceUnavailableException
     * @throws \App\Shared\Domain\Money\CurrencyMismatchException
     */
    public function evaluate(
        int $shippingMethodId,
        MarketContext $marketContext,
        Money $eligibleSubtotal,
    ): FreeShippingThresholdAssessment {
        if ($eligibleSubtotal->minorAmount < 0) {
            throw new InvalidArgumentException('Způsobilý součet objednávky nesmí být záporný.');
        }

        $price = $this->priceReader->findPrice($shippingMethodId, $marketContext);

        // Kontrola měny proběhne i tehdy, když metoda nemá hranici dopravy zdarma.
        $eligibleSubtotal->compareTo($price->amount);

        $threshold = $price->freeFromAmount;
        if ($threshold === null) {
            $status = FreeShippingThresholdStatus::NOT_CONFIGURED;
        } else {
            $status = $eligibleSubtotal->compareTo($threshold) >= 0
                ? FreeShippingThresholdStatus::REACHED
                : FreeShippingThresholdStatus::NOT_REACHED;
        }

        return new FreeShippingThresholdAssessment(
            $price->shippingMethodId,
            $price->salesMarketId,
            $eligibleSubtotal,
            $threshold,
            $status,
        );
    }
}
