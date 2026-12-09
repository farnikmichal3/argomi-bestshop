<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Pricing\Api\Dto\PriceHistoryPoint;
use App\Modules\Pricing\Api\Dto\ReferencePriceResult;
use App\Modules\Pricing\Api\Dto\VariantOfferAvailabilityEvent;
use App\Modules\Pricing\Api\PriceHistoryReader;
use App\Modules\Pricing\Api\PriceSubjectType;
use App\Modules\Pricing\Api\ReferencePriceCalculator;
use App\Modules\Pricing\Api\ReferencePricePolicyReader;
use App\Modules\Pricing\Api\ReferencePriceChannel;
use App\Modules\Pricing\Api\ReferencePriceStatus;
use App\Modules\Pricing\Api\VariantOfferAvailabilityReader;
use App\Shared\Domain\Money\Money;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Rekonstruuje historickou cenu konkrétní konfigurace pouze z doložených stavů.
 *
 * Automatický výsledek vyžaduje úplné hrubé cenové podklady i explicitně
 * ověřenou právní jednotku. Čisté/netto složky vyžadují historický Tax resolver
 * a končí ručním posouzením; současná sazba se nikdy nepoužije zpětně.
 */
final readonly class ReferencePriceCalculationService implements ReferencePriceCalculator
{
    public function __construct(
        private PriceHistoryReader $priceHistoryReader,
        private VariantOfferAvailabilityReader $availabilityReader,
        private ReferencePricePolicyReader $policyReader,
    ) {}

    /**
     * @param list<int> $selectedOptionValueIds Konfigurace musí být předem ověřena přes Catalog API.
     */
    public function calculate(
        int $productVariantId,
        array $selectedOptionValueIds,
        MarketContext $marketContext,
        DateTimeImmutable $periodStart,
        DateTimeImmutable $periodEnd,
    ): ReferencePriceResult {
        if ($productVariantId < 1 || $periodEnd <= $periodStart) {
            throw new InvalidArgumentException('Varianta nebo referenční období není platné.');
        }

        $optionIds = $this->validateOptionIds($selectedOptionValueIds);
        $availability = $this->availabilityReader->findHistoryForPeriod(
            $productVariantId,
            $periodStart,
            $periodEnd,
        );

        if ($availability === []) {
            return $this->manual(
                $productVariantId,
                $optionIds,
                $marketContext,
                $periodStart,
                $periodEnd,
                'HISTORICAL_AVAILABILITY_UNKNOWN',
            );
        }

        $initialAvailability = null;
        $firstEvent = $availability[0];
        if ($firstEvent->effectiveAt <= $periodStart) {
            $initialAvailability = $firstEvent->isAvailable;
        } elseif ($firstEvent->reason === 'variant_created') {
            // Před vytvořením varianty nemohla být veřejně nabízena.
            $initialAvailability = false;
        } else {
            // Baseline migrace ani pozdější aktivace nedokládají starší stav.
            return $this->manual(
                $productVariantId,
                $optionIds,
                $marketContext,
                $periodStart,
                $periodEnd,
                'HISTORICAL_AVAILABILITY_UNKNOWN',
                [],
                $availability,
            );
        }

        $components = [
            $this->priceHistoryReader->findHistory(
                PriceSubjectType::VARIANT,
                $productVariantId,
                $marketContext,
                $periodStart,
                $periodEnd,
            ),
        ];

        foreach ($optionIds as $optionId) {
            $components[] = $this->priceHistoryReader->findHistory(
                PriceSubjectType::CUSTOMER_OPTION_VALUE,
                $optionId,
                $marketContext,
                $periodStart,
                $periodEnd,
            );
        }

        $priceEvidence = [];
        foreach ($components as $points) {
            foreach ($points as $point) {
                $priceEvidence[] = $point;
            }
        }

        $timeline = [$periodStart->format('Y-m-d H:i:s.u') => $periodStart];
        foreach ($availability as $event) {
            if ($event->effectiveAt > $periodStart && $event->effectiveAt <= $periodEnd) {
                $timeline[$event->effectiveAt->format('Y-m-d H:i:s.u')] = $event->effectiveAt;
            }
        }
        foreach ($components as $points) {
            foreach ($points as $point) {
                if ($point->effectiveAt > $periodStart && $point->effectiveAt <= $periodEnd) {
                    $timeline[$point->effectiveAt->format('Y-m-d H:i:s.u')] = $point->effectiveAt;
                }
            }
        }

        $times = array_values($timeline);
        usort($times, static fn(DateTimeImmutable $left, DateTimeImmutable $right): int => $left <=> $right);

        $available = $initialAvailability;
        $availabilityIndex = $firstEvent->effectiveAt <= $periodStart ? 1 : 0;
        $minimum = null;
        $minimumFound = false;

        foreach ($times as $time) {
            while (
                isset($availability[$availabilityIndex])
                && $availability[$availabilityIndex]->effectiveAt <= $time
            ) {
                $available = $availability[$availabilityIndex]->isAvailable;
                $availabilityIndex++;
            }

            if (!$available) {
                continue;
            }

            $total = new Money(0, $marketContext->currency);
            foreach ($components as $points) {
                $point = $this->findEffectivePricePoint($points, $time);
                if ($point === null) {
                    return $this->manual(
                        $productVariantId,
                        $optionIds,
                        $marketContext,
                        $periodStart,
                        $periodEnd,
                        'HISTORICAL_PRICE_INCOMPLETE',
                        $priceEvidence,
                        $availability,
                    );
                }
                if (!$point->taxIncluded) {
                    return $this->manual(
                        $productVariantId,
                        $optionIds,
                        $marketContext,
                        $periodStart,
                        $periodEnd,
                        'HISTORICAL_TAX_CONTEXT_REQUIRED',
                        $priceEvidence,
                        $availability,
                    );
                }
                $total = $total->add($point->amount);
            }

            if ($total->minorAmount < 0) {
                return $this->rejected(
                    $productVariantId,
                    $optionIds,
                    $marketContext,
                    $periodStart,
                    $periodEnd,
                    'NEGATIVE_CONFIGURED_PRICE',
                    $priceEvidence,
                    $availability,
                );
            }

            if (!$minimumFound || $minimum === null || $total->minorAmount < $minimum->minorAmount) {
                $minimum = $total;
                $minimumFound = true;
            }
        }

        if (!$minimumFound || $minimum === null) {
            return $this->rejected(
                $productVariantId,
                $optionIds,
                $marketContext,
                $periodStart,
                $periodEnd,
                'NO_PUBLIC_AVAILABILITY',
                $priceEvidence,
                $availability,
            );
        }

        if (!$this->policyReader->isLegalReferenceUnitVerified(
            $productVariantId,
            $optionIds,
            $marketContext,
            ReferencePriceChannel::Storefront,
        )) {
            return $this->manual(
                $productVariantId,
                $optionIds,
                $marketContext,
                $periodStart,
                $periodEnd,
                'LEGAL_REFERENCE_UNIT_UNVERIFIED',
                $priceEvidence,
                $availability,
            );
        }

        return new ReferencePriceResult(
            ReferencePriceStatus::Automatic,
            $minimum,
            $productVariantId,
            $optionIds,
            $marketContext->marketId,
            $marketContext->currency,
            $periodStart,
            $periodEnd,
            null,
            ReferencePriceChannel::Storefront,
            'fixed-option-deltas-v1',
            $priceEvidence,
            $availability,
        );
    }

    /**
     * @param array<mixed> $ids
     * @return list<int>
     */
    private function validateOptionIds(array $ids): array
    {
        if (!array_is_list($ids)) {
            throw new InvalidArgumentException('ID zákaznických voleb musí být předána jako seznam.');
        }

        $result = [];
        $seen = [];
        foreach ($ids as $id) {
            if (!is_int($id) || $id < 1 || isset($seen[$id])) {
                throw new InvalidArgumentException('Konfigurace obsahuje neplatné nebo duplicitní ID volby.');
            }
            $seen[$id] = true;
            $result[] = $id;
        }
        sort($result, SORT_NUMERIC);
        return $result;
    }

    /**
     * @param list<PriceHistoryPoint> $points
     */
    private function findEffectivePricePoint(array $points, DateTimeImmutable $at): ?PriceHistoryPoint
    {
        $effective = null;
        foreach ($points as $point) {
            if ($point->effectiveAt > $at) {
                break;
            }
            $effective = $point;
        }
        return $effective;
    }

    /**
     * @param list<int> $optionIds
     * @param list<PriceHistoryPoint> $priceEvidence
     * @param list<VariantOfferAvailabilityEvent> $availabilityEvidence
     */
    private function manual(
        int $variantId,
        array $optionIds,
        MarketContext $context,
        DateTimeImmutable $start,
        DateTimeImmutable $end,
        string $reason,
        array $priceEvidence = [],
        array $availabilityEvidence = [],
    ): ReferencePriceResult {
        return new ReferencePriceResult(
            ReferencePriceStatus::ManualReview,
            null,
            $variantId,
            $optionIds,
            $context->marketId,
            $context->currency,
            $start,
            $end,
            $reason,
            ReferencePriceChannel::Storefront,
            'fixed-option-deltas-v1',
            $priceEvidence,
            $availabilityEvidence,
        );
    }

    /**
     * @param list<int> $optionIds
     * @param list<PriceHistoryPoint> $priceEvidence
     * @param list<VariantOfferAvailabilityEvent> $availabilityEvidence
     */
    private function rejected(
        int $variantId,
        array $optionIds,
        MarketContext $context,
        DateTimeImmutable $start,
        DateTimeImmutable $end,
        string $reason,
        array $priceEvidence = [],
        array $availabilityEvidence = [],
    ): ReferencePriceResult {
        return new ReferencePriceResult(
            ReferencePriceStatus::Rejected,
            null,
            $variantId,
            $optionIds,
            $context->marketId,
            $context->currency,
            $start,
            $end,
            $reason,
            ReferencePriceChannel::Storefront,
            'fixed-option-deltas-v1',
            $priceEvidence,
            $availabilityEvidence,
        );
    }
}
