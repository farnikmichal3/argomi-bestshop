<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Api;

use App\Modules\Inventory\Api\Dto\StockReservationDto;
use App\Shared\Domain\Quantity\Quantity;
use DateTimeImmutable;

interface StockReservationWriter
{
    /**
     * @throws InsufficientStockException
     * @throws StockNotReservableException
     * @throws \InvalidArgumentException
     */
    public function createReservation(
        int $variantId,
        Quantity $quantity,
        DateTimeImmutable $expiresAt,
    ): StockReservationDto;

    /**
     * Vrátí true pouze tehdy, pokud aktivní rezervace právě přešla do
     * terminálního stavu. Opakované uvolnění vrací false.
     *
     * @throws ReservationNotFoundException
     */
    public function releaseReservation(string $publicId): bool;

    /**
     * Atomicky spotřebuje rezervaci pro konkrétní položku již umístěné živé objednávky.
     * Opakované zpracování stejné položky vrací false.
     */
    public function consumeReservationForOrderItem(string $publicId, int $orderItemId): bool;

    /** Bezpečně vyprší nejvýše zadaný počet aktivních rezervací. */
    public function expireDueReservations(int $limit = 100): int;
}
