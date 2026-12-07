--TEST--
InventoryFacade delegates product availability reads through its public contract
--FILE--
<?php

use App\Modules\Inventory\Api\Dto\ProductAvailabilityDto;
use App\Modules\Inventory\Api\Dto\VariantAvailabilityDto;
use App\Modules\Inventory\Api\Dto\VariantAvailabilityStatus;
use App\Modules\Inventory\Api\InventoryFacade;
use App\Modules\Inventory\Api\ProductAvailabilityReader;
use App\Shared\Domain\Quantity\Quantity;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$expected = new ProductAvailabilityDto(
    42,
    [
        new VariantAvailabilityDto(
            7,
            'SKU-7',
            VariantAvailabilityStatus::InStock,
            Quantity::fromInteger(5),
            Quantity::fromInteger(2),
            Quantity::fromInteger(3),
            false,
        ),
    ],
    Quantity::fromInteger(3),
    0,
    0,
    false,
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

$facade = new InventoryFacade($reader);
Assert::true((new ReflectionClass(InventoryFacade::class))->isFinal());
Assert::true((new ReflectionClass(InventoryFacade::class))->isReadOnly());
Assert::same($expected, $facade->getProductAvailability(42));
Assert::exception(
    static fn () => $facade->getProductAvailability(0),
    InvalidArgumentException::class,
);

echo "OK\n";
?>
--EXPECT--
OK
