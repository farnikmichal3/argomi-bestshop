--TEST--
Inventory reservations atomically update stock, release idempotently and expire safely
--FILE--
<?php

use App\Modules\Inventory\Api\Dto\StockReservationStatus;
use App\Modules\Inventory\Api\InsufficientStockException;
use App\Modules\Inventory\Api\InventoryFacade;
use App\Modules\Inventory\Api\ReservationNotFoundException;
use App\Shared\Domain\Quantity\Quantity;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$facade = $integration->container->getByType(InventoryFacade::class);
$connection = $integration->database->getConnection();
$connection->beginTransaction();

try {
    $stock = $integration->database->table('stock_item')->where('product_variant_id', 1)->fetch();
    Assert::notNull($stock);
    Assert::same('0.000', Quantity::fromDecimal((string) $stock->quantity_reserved)->toDecimalString());

    $expiresAt = new DateTimeImmutable('+1 hour', new DateTimeZone('UTC'));

    // Veřejný kontrakt odmítá neplatné ID, nulové množství a nebudoucí expiraci.
    Assert::exception(
        static fn () => $facade->createReservation(0, Quantity::fromInteger(1), $expiresAt),
        InvalidArgumentException::class,
    );
    Assert::exception(
        static fn () => $facade->createReservation(1, Quantity::fromDecimal('0.000'), $expiresAt),
        InvalidArgumentException::class,
    );
    Assert::exception(
        static fn () => $facade->createReservation(
            1,
            Quantity::fromInteger(1),
            new DateTimeImmutable('-1 second', new DateTimeZone('UTC')),
        ),
        InvalidArgumentException::class,
    );
    Assert::exception(
        static fn () => $facade->expireDueReservations(0),
        InvalidArgumentException::class,
    );
    Assert::exception(
        static fn () => $facade->expireDueReservations(501),
        InvalidArgumentException::class,
    );
    Assert::exception(
        static fn () => $facade->releaseReservation('not-a-ulid'),
        InvalidArgumentException::class,
    );
    Assert::exception(
        static fn () => $facade->releaseReservation('01J9ZK3Q8M5N7V2R4T6X8B0C2D'),
        ReservationNotFoundException::class,
    );

    // Rezervace zachovává přesnost tří desetinných míst.
    $reservation = $facade->createReservation(1, Quantity::fromDecimal('2.125'), $expiresAt);
    Assert::same(StockReservationStatus::Active, $reservation->status);
    Assert::same('2.125', Quantity::fromDecimal((string) $integration->database->table('stock_item')
        ->where('product_variant_id', 1)->fetch()->quantity_reserved)->toDecimalString());

    Assert::true($facade->releaseReservation($reservation->publicId));
    Assert::false($facade->releaseReservation($reservation->publicId));
    Assert::same('0.000', Quantity::fromDecimal((string) $integration->database->table('stock_item')
        ->where('product_variant_id', 1)->fetch()->quantity_reserved)->toDecimalString());
    Assert::same('released', $integration->database->table('stock_reservation')
        ->where('public_id', $reservation->publicId)->fetch()->status);

    $expiring = $facade->createReservation(1, Quantity::fromDecimal('3.125'), $expiresAt);
    $integration->database->table('stock_reservation')->where('public_id', $expiring->publicId)
        ->update(['expires_at' => '2000-01-01 00:00:00.000000']);
    Assert::same(1, $facade->expireDueReservations());
    Assert::same(0, $facade->expireDueReservations());
    Assert::false($facade->releaseReservation($expiring->publicId));
    Assert::same('expired', $integration->database->table('stock_reservation')
        ->where('public_id', $expiring->publicId)->fetch()->status);
    Assert::same('0.000', Quantity::fromDecimal((string) $integration->database->table('stock_item')
        ->where('product_variant_id', 1)->fetch()->quantity_reserved)->toDecimalString());

    Assert::exception(
        static fn () => $facade->createReservation(5, Quantity::fromInteger(1), $expiresAt),
        InsufficientStockException::class,
    );
    Assert::exception(
        static fn () => $facade->createReservation(14, Quantity::fromInteger(1), $expiresAt),
        InsufficientStockException::class,
    );
    Assert::same('0.000', Quantity::fromDecimal((string) $integration->database->table('stock_item')
        ->where('product_variant_id', 14)->fetch()->quantity_reserved)->toDecimalString());
} finally {
    $connection->rollBack();
}

echo "OK\n";
?>
--EXPECT--
OK
