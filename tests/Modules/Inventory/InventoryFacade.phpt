--TEST--
InventoryFacade delegates public inventory read and write contracts
--FILE--
<?php

use App\Modules\Inventory\Api\Dto\ProductAvailabilityDto;
use App\Modules\Inventory\Api\Dto\StockReservationDto;
use App\Modules\Inventory\Api\Dto\StockReservationStatus;
use App\Modules\Inventory\Api\Dto\VariantAvailabilityDto;
use App\Modules\Inventory\Api\Dto\VariantAvailabilityStatus;
use App\Modules\Inventory\Api\InventoryAdminReader;
use App\Modules\Inventory\Api\InventoryFacade;
use App\Modules\Inventory\Api\ProductAvailabilityReader;
use App\Modules\Inventory\Api\StockMovementWriter;
use App\Modules\Inventory\Api\StockReservationWriter;
use App\Modules\Inventory\Api\Dto\StockMovementReason;
use App\Shared\Domain\Quantity\Quantity;
use DateTimeImmutable;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$expected = new ProductAvailabilityDto(
    42,
    [
        new VariantAvailabilityDto(7, 'SKU-7', VariantAvailabilityStatus::InStock,
            Quantity::fromInteger(5), Quantity::fromInteger(2), Quantity::fromInteger(3), false),
    ],
    Quantity::fromInteger(3), 0, 0, false,
);

$reader = new class($expected) implements ProductAvailabilityReader {
    public function __construct(private ProductAvailabilityDto $expected) {}
    public function getByProductId(int $productId): ProductAvailabilityDto
    {
        if ($productId < 1) {
            throw new InvalidArgumentException('Product ID must be positive.');
        }
        Assert::same(42, $productId);
        return $this->expected;
    }
};

$adminReader = new class implements InventoryAdminReader {
    public function getStockOverview(string $locale): array
    {
        Assert::same('cs', $locale);
        return [];
    }
    public function getMovementHistory(string $locale, ?int $variantId = null, int $limit = 100): array
    {
        Assert::same('cs', $locale);
        Assert::same(7, $variantId);
        Assert::same(25, $limit);
        return [];
    }
};

$reservation = new StockReservationDto(
    '01J9ZK3Q8M5N7V2R4T6X8B0C1D', 7, Quantity::fromInteger(2),
    StockReservationStatus::Active, new DateTimeImmutable('2030-01-01T00:00:00+00:00'),
);
$writer = new class($reservation) implements StockReservationWriter {
    public function __construct(private StockReservationDto $reservation) {}
    public function createReservation(int $variantId, Quantity $quantity, DateTimeImmutable $expiresAt): StockReservationDto
    {
        Assert::same(7, $variantId);
        Assert::same('2.000', $quantity->toDecimalString());
        return $this->reservation;
    }
    public function releaseReservation(string $publicId): bool
    {
        Assert::same($this->reservation->publicId, $publicId);
        return true;
    }
    public function consumeReservationForOrderItem(string $publicId, int $orderItemId): bool
    {
        Assert::same($this->reservation->publicId, $publicId);
        Assert::same(19, $orderItemId);
        return true;
    }
    public function expireDueReservations(int $limit = 100): int
    {
        Assert::same(10, $limit);
        return 3;
    }
};

$movementWriter = new class implements StockMovementWriter {
    public function record(
        int $variantId,
        Quantity $delta,
        StockMovementReason $reason,
        int $adminUserId,
        ?string $note,
    ): void {
        Assert::true($variantId > 0);
        Assert::true($adminUserId > 0);
    }
    public function setLowStockThreshold(int $variantId, Quantity $threshold): void
    {
        Assert::true($variantId > 0);
        Assert::true($threshold->milliUnits >= 0);
    }
};

$facade = new InventoryFacade($reader, $adminReader, $writer, $movementWriter);
Assert::true((new ReflectionClass(InventoryFacade::class))->isFinal());
Assert::true((new ReflectionClass(InventoryFacade::class))->isReadOnly());
Assert::same($expected, $facade->getProductAvailability(42));
Assert::same([], $facade->getStockOverview('cs'));
Assert::same([], $facade->getMovementHistory('cs', 7, 25));
Assert::same($reservation, $facade->createReservation(7, Quantity::fromInteger(2), $reservation->expiresAt));
Assert::true($facade->releaseReservation($reservation->publicId));
Assert::true($facade->consumeReservationForOrderItem($reservation->publicId, 19));
Assert::same(3, $facade->expireDueReservations(10));
$facade->setLowStockThreshold(7, Quantity::fromInteger(5));
Assert::exception(static fn () => $facade->getProductAvailability(0), InvalidArgumentException::class);

echo "OK\n";
?>
--EXPECT--
OK
