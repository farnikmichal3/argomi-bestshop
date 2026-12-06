<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Api;

use App\Modules\Market\Api\Dto\MarketContext;
use RuntimeException;

/**
 * Typovaná informace o chybějící přesné ceně dopravy.
 *
 * Prezentační vrstvy mají použít translationKey; interní ID se zákazníkovi nezobrazuje.
 */
final class ShippingPriceUnavailableException extends RuntimeException
{
    public const TRANSLATION_KEY = 'shipping.price_unavailable';

    public function __construct(
        public readonly int $shippingMethodId,
        public readonly MarketContext $marketContext,
    ) {
        parent::__construct(self::TRANSLATION_KEY);
    }
}
