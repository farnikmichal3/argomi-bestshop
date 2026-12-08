--TEST--
InventoryAdminReaderService validates locale, variant and history bounds before repository access
--FILE--
<?php

use App\Modules\Inventory\Application\InventoryAdminReaderRepository;
use App\Modules\Inventory\Application\InventoryAdminReaderService;
use App\Modules\Inventory\Application\InventoryAdminRepository;
use Tester\Assert;

$rootDir = dirname(__DIR__, 3);
require $rootDir . '/vendor/autoload.php';

$repository = new class implements InventoryAdminRepository {
    public int $stockCalls = 0;
    public int $movementCalls = 0;

    public function findStockOverview(string $locale): array
    {
        $this->stockCalls++;
        Assert::same('cs', $locale);
        return [];
    }

    public function findMovementHistory(string $locale, ?int $variantId, int $limit): array
    {
        $this->movementCalls++;
        Assert::same('en', $locale);
        Assert::same(7, $variantId);
        Assert::same(200, $limit);
        return [];
    }
};

$service = new InventoryAdminReaderService($repository);
Assert::same([], $service->getStockOverview('cs'));
Assert::same([], $service->getMovementHistory('en', 7, 200));
Assert::same(1, $repository->stockCalls);
Assert::same(1, $repository->movementCalls);

Assert::exception(static fn () => $service->getStockOverview('invalid_locale'), InvalidArgumentException::class);
Assert::exception(static fn () => $service->getMovementHistory('cs', 0), InvalidArgumentException::class);
Assert::exception(static fn () => $service->getMovementHistory('cs', null, 0), InvalidArgumentException::class);
Assert::exception(static fn () => $service->getMovementHistory('cs', null, 201), InvalidArgumentException::class);
Assert::same(1, $repository->stockCalls);
Assert::same(1, $repository->movementCalls);

echo "OK\n";
?>
--EXPECT--
OK
