--TEST--
Inventory admin read model returns typed stock overview and movement history through the public facade
--FILE--
<?php

use App\Modules\Inventory\Api\Dto\StockItemOverviewDto;
use App\Modules\Inventory\Api\Dto\StockMovementOverviewDto;
use App\Modules\Inventory\Api\InventoryFacade;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);

/** @var InventoryFacade $facade */
$facade = $integration->container->getByType(InventoryFacade::class);

$items = $facade->getStockOverview('cs');
if ($items === []) {
    throw new RuntimeException('Expected seeded active variants in the inventory overview.');
}

foreach ($items as $item) {
    Assert::type(StockItemOverviewDto::class, $item);
    Assert::true($item->variantId > 0);
    Assert::true($item->productCode !== '');
    Assert::true($item->productName !== '');
    Assert::true($item->sku !== '');

    if ($item->trackStock) {
        Assert::true($item->hasStockRecord);
        Assert::true($item->quantityOnHand !== null);
        Assert::true($item->quantityReserved !== null);
        Assert::true($item->quantityAvailable !== null);
        Assert::true($item->lowStockThreshold !== null);
        Assert::true($item->quantityAvailable->milliUnits >= 0);
    }

    if (!$item->hasStockRecord) {
        Assert::null($item->quantityOnHand);
        Assert::null($item->quantityReserved);
        Assert::null($item->quantityAvailable);
    }
}

$selected = $items[0];
$filteredMovements = $facade->getMovementHistory('cs', $selected->variantId, 50);
Assert::true(count($filteredMovements) <= 50);
foreach ($filteredMovements as $movement) {
    Assert::type(StockMovementOverviewDto::class, $movement);
    Assert::same($selected->variantId, $movement->variantId);
    Assert::true($movement->id > 0);
    Assert::true($movement->sku !== '');
    Assert::true($movement->productName !== '');
    Assert::true(in_array($movement->actorType, ['admin', 'system', 'order', 'legacy'], true));
    Assert::same($movement->actorType === 'admin', $movement->adminEmail !== null);
}

$latestMovements = $facade->getMovementHistory('en', null, 200);
Assert::true(count($latestMovements) <= 200);
foreach ($latestMovements as $movement) {
    Assert::type(StockMovementOverviewDto::class, $movement);
    Assert::true($movement->id > 0);
}

echo "OK\n";
?>
--EXPECT--
OK
