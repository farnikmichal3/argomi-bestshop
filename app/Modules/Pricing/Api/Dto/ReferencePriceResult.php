<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api\Dto;

use App\Modules\Pricing\Api\ReferencePriceChannel;
use App\Modules\Pricing\Api\ReferencePriceStatus;
use App\Shared\Domain\Money\Currency;
use App\Shared\Domain\Money\Money;
use DateTimeImmutable;
use InvalidArgumentException;

/** Výsledek výpočtu včetně identity a auditních důkazů. */
final readonly class ReferencePriceResult
{
    /**
     * @param list<int> $selectedOptionValueIds
     * @param list<PriceHistoryPoint> $priceEvidence
     * @param list<VariantOfferAvailabilityEvent> $availabilityEvidence
     */
    public function __construct(
        public ReferencePriceStatus $status,
        public ?Money $amount,
        public int $productVariantId,
        public array $selectedOptionValueIds,
        public int $salesMarketId,
        public Currency $currency,
        public DateTimeImmutable $periodStart,
        public DateTimeImmutable $periodEnd,
        public ?string $reasonCode,
        public ReferencePriceChannel $channel = ReferencePriceChannel::Storefront,
        public string $pricingModelVersion = 'fixed-option-deltas-v1',
        public array $priceEvidence = [],
        public array $availabilityEvidence = [],
    ) {
        if ($productVariantId < 1 || $salesMarketId < 1 || $periodEnd <= $periodStart || trim($pricingModelVersion) === '') {
            throw new InvalidArgumentException('Identita nebo období referenční ceny není platné.');
        }
        if (($status === ReferencePriceStatus::Automatic) !== ($amount !== null)) {
            throw new InvalidArgumentException('Částka smí být přítomna pouze u automatického výsledku.');
        }
        if ($amount !== null && $amount->currency->code !== $currency->code) {
            throw new InvalidArgumentException('Měna výsledné částky neodpovídá trhu.');
        }
        if ($status === ReferencePriceStatus::Automatic && $reasonCode !== null) {
            throw new InvalidArgumentException('Automatický výsledek nesmí obsahovat důvod ručního posouzení.');
        }
        if ($status !== ReferencePriceStatus::Automatic && ($reasonCode === null || trim($reasonCode) === '')) {
            throw new InvalidArgumentException('Neautomatický výsledek musí obsahovat stabilní důvod.');
        }
    }
}
