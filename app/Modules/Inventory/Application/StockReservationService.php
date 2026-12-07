<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

use App\Modules\Inventory\Api\Dto\StockReservationDto;
use App\Modules\Inventory\Api\Dto\StockReservationStatus;
use App\Modules\Inventory\Api\StockReservationWriter;
use App\Shared\Application\Transaction\Transaction;
use App\Shared\Domain\Clock\Clock;
use App\Shared\Domain\PublicId\PublicIdGenerator;
use App\Shared\Domain\Quantity\Quantity;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final readonly class StockReservationService implements StockReservationWriter
{
    public function __construct(
        private StockReservationRepository $repository,
        private Transaction $transaction,
        private Clock $clock,
        private PublicIdGenerator $publicIdGenerator,
    ) {}

    public function createReservation(
        int $variantId,
        Quantity $quantity,
        DateTimeImmutable $expiresAt,
    ): StockReservationDto {
        $now = $this->utc($this->clock->now());
        $expiresAt = $this->utc($expiresAt);

        if ($variantId < 1 || $quantity->milliUnits <= 0 || $expiresAt <= $now) {
            throw new InvalidArgumentException('Rezervace vyžaduje kladné ID varianty, kladné množství a budoucí expiraci.');
        }

        $publicId = $this->publicIdGenerator->generate();
        $this->transaction->run(fn() => $this->repository->create(
            $variantId,
            $publicId,
            $quantity,
            $expiresAt,
            $now,
        ));

        return new StockReservationDto(
            $publicId->toString(),
            $variantId,
            $quantity,
            StockReservationStatus::Active,
            $expiresAt,
        );
    }

    public function releaseReservation(string $publicId): bool
    {
        if (preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/', $publicId) !== 1) {
            throw new InvalidArgumentException('Identifikátor rezervace musí být platný ULID.');
        }

        $now = $this->utc($this->clock->now());

        return $this->transaction->run(
            fn(): bool => $this->repository->release($publicId, $now),
        );
    }

    public function consumeReservationForOrderItem(string $publicId, int $orderItemId): bool
    {
        if (preg_match('/\\A[0-7][0-9A-HJKMNP-TV-Z]{25}\\z/', $publicId) !== 1 || $orderItemId < 1) {
            throw new InvalidArgumentException('Spotřeba rezervace vyžaduje platný ULID a kladné ID položky objednávky.');
        }

        $now = $this->utc($this->clock->now());

        return $this->transaction->run(
            fn(): bool => $this->repository->consumeForOrderItem($publicId, $orderItemId, $now),
        );
    }

    public function expireDueReservations(int $limit = 100): int
    {
        if ($limit < 1 || $limit > 500) {
            throw new InvalidArgumentException('Limit expirace musí být v rozsahu 1 až 500.');
        }

        $now = $this->utc($this->clock->now());

        return $this->transaction->run(
            fn(): int => $this->repository->expireDue($now, $limit),
        );
    }

    private function utc(DateTimeImmutable $dateTime): DateTimeImmutable
    {
        return $dateTime->setTimezone(new DateTimeZone('UTC'));
    }
}
