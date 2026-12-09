--TEST--
Inventory consumes a reservation once for a placed live order item
--FILE--
<?php

use App\Modules\Inventory\Api\Dto\StockReservationStatus;
use App\Modules\Inventory\Api\InventoryFacade;
use App\Shared\Domain\Quantity\Quantity;
use LogicException;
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
    // Zdrojovou demo objednávku načteme odděleně. INSERT ... SELECT ze stejné
    // tabulky by v kombinaci s jejími ochrannými triggery vyvolal MySQL 1442.
    $sourceOrder = $integration->database->table('shop_order')
        ->where('order_number', '2026-000003')->fetch();
    Assert::notNull($sourceOrder);

    $connection->query(
        'INSERT INTO shop_order (
            public_id, order_number, customer_id, email, status, is_demo, locale, currency,
            sales_market_id, prices_include_tax, subtotal_net_minor, adjustments_net_minor,
            tax_total_minor, grand_total_minor, billing_address, shipping_address,
            customer_note, placed_at, created_at
        ) VALUES (?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?)',
        '01J9ZK3Q8M5N7V2R4T6X8B0C2D',
        'F618-TEST-0001',
        $sourceOrder->customer_id,
        $sourceOrder->email,
        $sourceOrder->status,
        $sourceOrder->locale,
        $sourceOrder->currency,
        $sourceOrder->sales_market_id,
        $sourceOrder->prices_include_tax,
        $sourceOrder->subtotal_net_minor,
        $sourceOrder->adjustments_net_minor,
        $sourceOrder->tax_total_minor,
        $sourceOrder->grand_total_minor,
        $sourceOrder->billing_address,
        $sourceOrder->shipping_address,
        $sourceOrder->customer_note,
        $sourceOrder->created_at,
    );

    $order = $integration->database->table('shop_order')
        ->where('order_number', 'F618-TEST-0001')->fetch();
    Assert::notNull($order);

    // Test potřebuje jen jednu položku s variantou 2. Zdroj načteme samostatně
    // a vytvoříme pro ni kompletní daňový snapshot; historická demo objednávka
    // je LEGACY_UNAVAILABLE a její daňová data proto nekopírujeme ani nedopočítáváme.
    $sourceItem = $integration->database->table('shop_order_item')
        ->where('shop_order_id', $sourceOrder->id)
        ->where('product_variant_id', 2)
        ->fetch();
    Assert::notNull($sourceItem);

    $connection->query(
        'INSERT INTO shop_order_item (
            shop_order_id, product_id, product_variant_id, sku, product_name, variant_label,
            attributes_snapshot, quantity, base_unit_price_minor, options_unit_total_minor,
            tax_rate_bp, line_net_minor, line_tax_minor, line_gross_minor
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        $order->id,
        $sourceItem->product_id,
        $sourceItem->product_variant_id,
        $sourceItem->sku,
        $sourceItem->product_name,
        $sourceItem->variant_label,
        $sourceItem->attributes_snapshot,
        $sourceItem->quantity,
        $sourceItem->base_unit_price_minor,
        $sourceItem->options_unit_total_minor,
        $sourceItem->tax_rate_bp,
        $sourceItem->line_net_minor,
        $sourceItem->line_tax_minor,
        $sourceItem->line_gross_minor,
    );

    $item = $integration->database->table('shop_order_item')
        ->where('shop_order_id', $order->id)
        ->where('product_variant_id', 2)
        ->fetch();
    Assert::notNull($item);

    $context = json_encode([
        'schemaVersion' => 1,
        'marketCode' => 'CZ',
        'currency' => (string) $sourceOrder->currency,
        'taxPoint' => '2026-12-07',
    ], JSON_THROW_ON_ERROR);
    $resolution = json_encode([
        'schemaVersion' => 1,
        'regimeCode' => 'DOMESTIC_B2C',
        'jurisdictionCode' => 'CZ',
        'taxTreatmentCode' => 'STANDARD',
    ], JSON_THROW_ON_ERROR);
    $hash = hash('sha256', $context . $resolution, true);
    $createdAt = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');

    $connection->query(
        'INSERT INTO shop_order_tax_component (
            shop_order_id, shop_order_item_id, shop_order_adjustment_id, component_no,
            supply_group_key, supply_role, jurisdiction_code, tax_regime_code,
            tax_treatment_code, tax_class_code_snapshot, tax_profile_code_snapshot,
            tax_profile_version_no, tax_rule_code_snapshot, tax_point_date, tax_rate_bp,
            tax_included, taxable_net_minor, tax_minor, gross_minor
        ) VALUES (?, ?, NULL, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        $order->id,
        $item->id,
        '01J00000000000000000000001',
        'MAIN_SUPPLY',
        'CZ',
        'DOMESTIC',
        'STANDARD',
        'STANDARD',
        'default-cz',
        1,
        'CZ-STANDARD-2026',
        '2026-12-07',
        $item->tax_rate_bp,
        $sourceOrder->prices_include_tax,
        $item->line_net_minor,
        $item->line_tax_minor,
        $item->line_gross_minor,
    );

    $connection->query(
        "UPDATE shop_order
         SET subtotal_net_minor = ?,
             adjustments_net_minor = 0,
             tax_total_minor = ?,
             grand_total_minor = ?,
             tax_snapshot_status = 'COMPLETE',
             tax_snapshot_version = 1,
             tax_context_snapshot = ?,
             tax_resolution_snapshot = ?,
             tax_snapshot_hash = ?,
             tax_snapshot_created_at = ?
         WHERE id = ?",
        $item->line_net_minor,
        $item->line_tax_minor,
        $item->line_gross_minor,
        $context,
        $resolution,
        $hash,
        $createdAt,
        $order->id,
    );

    $item = $integration->database->table('shop_order_item')
        ->where('shop_order_id', $order->id)
        ->where('product_variant_id', 2)
        ->fetch();
    Assert::notNull($item);

    $stockBefore = $integration->database->table('stock_item')
        ->where('product_variant_id', 2)->fetch();
    Assert::notNull($stockBefore);
    $onHandBefore = Quantity::fromDecimal((string) $stockBefore->quantity_on_hand);
    $reservedBefore = Quantity::fromDecimal((string) $stockBefore->quantity_reserved);
    $quantity = Quantity::fromDecimal((string) $item->quantity);

    $reservation = $facade->createReservation(
        2,
        $quantity,
        new DateTimeImmutable('+1 hour', new DateTimeZone('UTC')),
    );
    Assert::same(StockReservationStatus::Active, $reservation->status);

    // Demo objednávka nesmí rezervaci spotřebovat ani změnit sklad.
    Assert::exception(
        static fn () => $facade->consumeReservationForOrderItem($reservation->publicId, (int) $sourceItem->id),
        LogicException::class,
    );
    Assert::same('active', $integration->database->table('stock_reservation')
        ->where('public_id', $reservation->publicId)->fetch()->status);

    // Ani neumístěná živá objednávka nesmí vyvolat fyzický odpis.
    Assert::exception(
        static fn () => $facade->consumeReservationForOrderItem($reservation->publicId, (int) $item->id),
        LogicException::class,
    );
    $stockAfterRejectedConsumption = $integration->database->table('stock_item')
        ->where('product_variant_id', 2)->fetch();
    Assert::same(
        $onHandBefore->toDecimalString(),
        Quantity::fromDecimal((string) $stockAfterRejectedConsumption->quantity_on_hand)->toDecimalString(),
    );
    Assert::same(
        $reservedBefore->add($quantity)->toDecimalString(),
        Quantity::fromDecimal((string) $stockAfterRejectedConsumption->quantity_reserved)->toDecimalString(),
    );
    Assert::same('active', $integration->database->table('stock_reservation')
        ->where('public_id', $reservation->publicId)->fetch()->status);

    // Teprve umístěná živá objednávka smí provést spotřebu rezervace.
    $connection->query(
        'UPDATE shop_order SET placed_at = UTC_TIMESTAMP() WHERE id = ?',
        $order->id,
    );

    Assert::true($facade->consumeReservationForOrderItem($reservation->publicId, (int) $item->id));
    Assert::false($facade->consumeReservationForOrderItem($reservation->publicId, (int) $item->id));

    $stockAfter = $integration->database->table('stock_item')
        ->where('product_variant_id', 2)->fetch();
    Assert::same(
        $onHandBefore->subtract($quantity)->toDecimalString(),
        Quantity::fromDecimal((string) $stockAfter->quantity_on_hand)->toDecimalString(),
    );
    Assert::same(
        $reservedBefore->toDecimalString(),
        Quantity::fromDecimal((string) $stockAfter->quantity_reserved)->toDecimalString(),
    );

    $storedReservation = $integration->database->table('stock_reservation')
        ->where('public_id', $reservation->publicId)->fetch();
    Assert::same('consumed', $storedReservation->status);
    Assert::same((int) $item->id, (int) $storedReservation->shop_order_item_id);
    Assert::same(1, $integration->database->table('stock_movement')
        ->where('reason', 'sale')
        ->where('reference_type', 'shop_order_item')
        ->where('reference_id', $item->id)
        ->count('*'));
} finally {
    $connection->rollBack();
}

echo "OK\n";
?>
--EXPECT--
OK
