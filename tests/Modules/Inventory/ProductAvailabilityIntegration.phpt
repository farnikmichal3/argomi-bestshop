--TEST--
Inventory product availability aggregates tracked variants and keeps untracked and missing records distinct
--FILE--
<?php

use App\Modules\Inventory\Api\Dto\VariantAvailabilityStatus;
use App\Modules\Inventory\Api\InventoryFacade;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);

/** @var InventoryFacade $facade */
$facade = $integration->container->getByType(InventoryFacade::class);

/** @var Explorer $database */
$database = $integration->database;

/**
 * Test nefixuje demo sklad na historickou hodnotu. Ruční příjem/vratku/úpravu
 * může legitimně provést administrátor při ověřování UI. Aktuální očekávání
 * se proto sestaví z aktuálního stavu a ověří se jeho návaznost na auditní
 * pohyby, včetně typu aktéra a identity administrátora.
 *
 * @return list<array{id:int,track_stock:bool,allow_backorder:bool,quantity:?string,reserved:?string,movement_delta:string,invalid_manual_actor_count:int}>
 */
$loadExpectedVariants = static function (int $productId) use ($database): array {
    $rows = $database->query(
        'SELECT pv.id, si.track_stock, si.allow_backorder, '
        . 'CAST(si.quantity_on_hand AS CHAR) AS quantity_on_hand, '
        . 'CAST(si.quantity_reserved AS CHAR) AS quantity_reserved, '
        . 'CAST(COALESCE(movement_totals.movement_delta, 0) AS CHAR) AS movement_delta, '
        . 'movement_totals.invalid_manual_actor_count '
        . 'FROM product_variant pv '
        . 'LEFT JOIN stock_item si ON si.product_variant_id = pv.id '
        . 'LEFT JOIN ('
        . ' SELECT product_variant_id, SUM(delta) AS movement_delta, '
        . ' SUM(CASE WHEN reason IN (\'receipt\', \'return\', \'adjustment\') '
        . ' AND (actor_type <> \'admin\' OR admin_user_id IS NULL) THEN 1 ELSE 0 END) AS invalid_manual_actor_count '
        . ' FROM stock_movement GROUP BY product_variant_id'
        . ') movement_totals ON movement_totals.product_variant_id = pv.id '
        . 'WHERE pv.product_id = ? AND pv.is_active = 1 '
        . 'ORDER BY pv.sort_order, pv.id',
        $productId,
    )->fetchAll();

    $expected = [];
    foreach ($rows as $row) {
        if ($row->id === null) {
            continue;
        }

        $expected[] = [
            'id' => (int) $row->id,
            'track_stock' => $row->track_stock !== null && (bool) $row->track_stock,
            'allow_backorder' => $row->allow_backorder !== null && (bool) $row->allow_backorder,
            'quantity' => $row->quantity_on_hand === null ? null : (string) $row->quantity_on_hand,
            'reserved' => $row->quantity_reserved === null ? null : (string) $row->quantity_reserved,
            'movement_delta' => (string) ($row->movement_delta ?? '0.000'),
            'invalid_manual_actor_count' => (int) ($row->invalid_manual_actor_count ?? 0),
        ];
    }

    return $expected;
};

$tshirtExpected = $loadExpectedVariants(1);
$tshirt = $facade->getProductAvailability(1);
Assert::same(1, $tshirt->productId);
Assert::count(count($tshirtExpected), $tshirt->variants);
Assert::same(6, count($tshirtExpected));

$expectedTrackedAvailable = 0;
$expectedUntracked = 0;
$expectedMissing = 0;
$expectedBackorder = false;

foreach ($tshirtExpected as $index => $expected) {
    $actual = $tshirt->variants[$index];
    Assert::same($expected['id'], $actual->variantId);
    Assert::same($expected['allow_backorder'], $actual->allowBackorder);
    Assert::same(0, $expected['invalid_manual_actor_count'], 'Manual movements must identify their administrator actor.');

    if ($expected['quantity'] === null) {
        Assert::same(VariantAvailabilityStatus::MissingStockRecord, $actual->status);
        $expectedMissing++;
        continue;
    }

    if (!$expected['track_stock']) {
        Assert::same(VariantAvailabilityStatus::Untracked, $actual->status);
        $expectedUntracked++;
        continue;
    }

    Assert::same($expected['quantity'], $expected['movement_delta'], 'Physical stock must reconcile to the append-only movement ledger.');

    $onHand = App\\Shared\\Domain\\Quantity\\Quantity::fromDecimal($expected['quantity']);
    $reserved = App\\Shared\\Domain\\Quantity\\Quantity::fromDecimal($expected['reserved'] ?? '0.000');
    $available = $onHand->subtract($reserved);
    if ($available->compareTo(App\\Shared\\Domain\\Quantity\\Quantity::fromInteger(0)) < 0) {
        $available = App\\Shared\\Domain\\Quantity\\Quantity::fromInteger(0);
    }

    Assert::same($onHand->toDecimalString(), $actual->quantityOnHand?->toDecimalString());
    Assert::same($reserved->toDecimalString(), $actual->quantityReserved?->toDecimalString());
    Assert::same($available->toDecimalString(), $actual->quantityAvailable?->toDecimalString());

    if ($available->compareTo(App\\Shared\\Domain\\Quantity\\Quantity::fromInteger(0)) > 0) {
        Assert::same(VariantAvailabilityStatus::InStock, $actual->status);
        $expectedTrackedAvailable += $available->milliUnits;
    } elseif ($expected['allow_backorder']) {
        Assert::same(VariantAvailabilityStatus::Backorder, $actual->status);
        $expectedBackorder = true;
    } else {
        Assert::same(VariantAvailabilityStatus::OutOfStock, $actual->status);
    }
}

Assert::same($expectedUntracked, $tshirt->untrackedVariantCount);
Assert::same($expectedMissing, $tshirt->missingStockRecordCount);
Assert::same($expectedBackorder, $tshirt->hasBackorderVariant);
Assert::same(
    App\\Shared\\Domain\\Quantity\\new Quantity($expectedTrackedAvailable)->toDecimalString(),
    $tshirt->trackedQuantityAvailable->toDecimalString(),
);

$chargerExpected = $loadExpectedVariants(3);
$charger = $facade->getProductAvailability(3);
Assert::same(3, $charger->productId);
Assert::count(count($chargerExpected), $charger->variants);
foreach ($chargerExpected as $index => $expected) {
    $actual = $charger->variants[$index];
    Assert::same($expected['id'], $actual->variantId);
    Assert::same($expected['allow_backorder'], $actual->allowBackorder);
    Assert::same(0, $expected['invalid_manual_actor_count']);
    if ($expected['track_stock'] && $expected['quantity'] !== null) {
        Assert::same($expected['quantity'], $expected['movement_delta']);
    }
}

Assert::same([], $facade->getProductAvailability(PHP_INT_MAX)->variants);
Assert::exception(
    static fn () => $facade->getProductAvailability(0),
    InvalidArgumentException::class,
);

echo "OK\n";
?>
--EXPECT--
OK
