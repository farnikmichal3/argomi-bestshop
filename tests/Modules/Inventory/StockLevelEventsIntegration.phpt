--TEST--
Inventory dispatches StockLow and OutOfStock domain events on threshold crossings
--FILE--
<?php

use App\Modules\Inventory\Api\Dto\StockMovementReason;
use App\Modules\Inventory\Api\Event\OutOfStock;
use App\Modules\Inventory\Api\Event\StockLow;
use App\Modules\Inventory\Infrastructure\Persistence\DatabaseStockMovementRepository;
use App\Modules\Inventory\Infrastructure\Persistence\DatabaseStockReservationRepository;
use App\Shared\Application\Event\EventDispatcher;
use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Domain\PublicId\PublicId;
use App\Shared\Domain\Quantity\Quantity;
use DateTimeImmutable;
use DateTimeZone;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$connection = $integration->database->getConnection();
$connection->beginTransaction();

$dispatcher = new class implements EventDispatcher {
    /** @var list<DomainEvent> */
    public array $events = [];

    public function dispatch(DomainEvent $event): void
    {
        $this->events[] = $event;
    }
};

try {
    $stock = $integration->database->table('stock_item')->where('product_variant_id', 1)->fetch();
    Assert::notNull($stock);

    $integration->database->table('stock_item')
        ->where('product_variant_id', 1)
        ->update([
            'track_stock' => 1,
            'allow_backorder' => 0,
            'quantity_on_hand' => '10.000',
            'quantity_reserved' => '0.000',
            'low_stock_threshold' => '5.000',
        ]);

    $movementRepository = new DatabaseStockMovementRepository($integration->database, $dispatcher);
    $movementRepository->record(
        1,
        Quantity::fromInteger(-6),
        StockMovementReason::Adjustment,
        null,
    );
    Assert::count(1, $dispatcher->events);
    $firstEvent = $dispatcher->events[0];
    Assert::type(StockLow::class, $firstEvent);
    if (!$firstEvent instanceof StockLow) {
        throw new RuntimeException('Expected StockLow event.');
    }
    Assert::same(1, $firstEvent->variantId);
    Assert::same('4.000', $firstEvent->availableQuantity->toDecimalString());
    Assert::same('5.000', $firstEvent->threshold->toDecimalString());

    $movementRepository->record(
        1,
        Quantity::fromInteger(-4),
        StockMovementReason::Adjustment,
        null,
    );
    Assert::count(2, $dispatcher->events);
    $secondEvent = $dispatcher->events[1];
    Assert::type(OutOfStock::class, $secondEvent);
    if (!$secondEvent instanceof OutOfStock) {
        throw new RuntimeException('Expected OutOfStock event.');
    }

    // Změna limitu sama vyvolá StockLow, pokud aktuální dostupnost nově spadá pod limit.
    $integration->database->table('stock_item')
        ->where('product_variant_id', 1)
        ->update([
            'allow_backorder' => 0,
            'quantity_on_hand' => '4.000',
            'quantity_reserved' => '0.000',
            'low_stock_threshold' => '0.000',
        ]);
    $movementRepository->setLowStockThreshold(1, Quantity::fromInteger(5));
    Assert::count(3, $dispatcher->events);
    $thresholdEvent = $dispatcher->events[2];
    Assert::type(StockLow::class, $thresholdEvent);

    // Rezervace mění fyzicky dostupné množství a používá stejnou přechodovou logiku.
    $integration->database->table('stock_item')
        ->where('product_variant_id', 1)
        ->update([
            'quantity_on_hand' => '10.000',
            'quantity_reserved' => '0.000',
            'low_stock_threshold' => '5.000',
            'allow_backorder' => 0,
        ]);
    $reservationRepository = new DatabaseStockReservationRepository($integration->database, $dispatcher);
    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $expiresAt = $now->modify('+1 hour');

    $first = PublicId::fromString('01J9ZK3Q8M5N7V2R4T6X8B0C2D');
    $second = PublicId::fromString('01J9ZK3Q8M5N7V2R4T6X8B0C2E');

    $reservationRepository->create(1, $first, Quantity::fromInteger(6), $expiresAt, $now);
    Assert::count(4, $dispatcher->events);
    $reservationLowEvent = $dispatcher->events[3];
    Assert::type(StockLow::class, $reservationLowEvent);

    $reservationRepository->create(1, $second, Quantity::fromInteger(4), $expiresAt, $now);
    Assert::count(5, $dispatcher->events);
    $reservationOutEvent = $dispatcher->events[4];
    Assert::type(OutOfStock::class, $reservationOutEvent);

    $reservationRepository->release($second->toString(), $now);
    $reservationRepository->release($first->toString(), $now);

    // Backorder zůstává objednatelný, proto při nulové fyzické zásobě nevzniká OutOfStock.
    $integration->database->table('stock_item')
        ->where('product_variant_id', 1)
        ->update([
            'quantity_on_hand' => '1.000',
            'quantity_reserved' => '0.000',
            'low_stock_threshold' => '0.000',
            'allow_backorder' => 1,
        ]);
    $backorder = PublicId::fromString('01J9ZK3Q8M5N7V2R4T6X8B0C2F');
    $reservationRepository->create(1, $backorder, Quantity::fromInteger(1), $expiresAt, $now);
    Assert::count(5, $dispatcher->events);
    $reservationRepository->release($backorder->toString(), $now);
} finally {
    $connection->rollBack();
}

echo "OK\n";
?>
--EXPECT--
OK
