<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api\Dto;

use App\Modules\Pricing\Api\ReferencePriceStatus;
use App\Modules\Pricing\Api\ReferencePriceChannel;
use App\Shared\Domain\Money\Money;
use DateTimeImmutable;
use InvalidArgumentException;

/** Výsledek výpočtu včetně důvodu bezpečného zastavení. */
final readonly class ReferencePriceResult
{
    /**
     * @param list<int> $selectedOptionValueIds
     */
    public function __construct(
        public ReferencePriceStatus $status,
        public ?Money $amount,
        public int $productVariantId,
        public array $selectedOptionValueIds,
        public int $salesMarketId,
        public DateTimeImmutable $periodStart,
        public DateTimeImmutable $periodEnd,
        public ?string $reasonCode,
        public ReferencePriceChannel $channel = ReferencePriceChannel::Storefront,
    ) {
        if ($productVariantId < 1 || $salesMarketId < 1 || $periodEnd <= $periodStart) {
            throw new InvalidArgumentException('Identita nebo období referenční ceny není platné.');
        }
        foreach ($selectedOptionValueIds as $id) {
            if (!is_int($id) || $id < 1) {
                throw new InvalidArgumentException('Konfigurace obsahuje neplatné ID hodnoty zákaznické volby.');
            }
        }
        if (($status === ReferencePriceStatus::Automatic) !== ($amount !== null)) {
            throw new InvalidArgumentException('Částka smí být přítomna pouze u automatického výsledku.');
        }
        if ($status === ReferencePriceStatus::Automatic && $reasonCode !== null) {
            throw new InvalidArgumentException('Automatický výsledek nesmí obsahovat důvod ručního posouzení.');
        }
        if ($status !== ReferencePriceStatus::Automatic && ($reasonCode === null || trim($reasonCode) === '')) {
            throw new InvalidArgumentException('Neautomatický výsledek musí obsahovat stabilní důvod.');
        }
    }
}
