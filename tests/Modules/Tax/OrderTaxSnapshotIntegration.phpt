--TEST--
Order tax snapshots require complete component breakdowns and are immutable after placement
--FILE--
<?php

use Nette\Database\Explorer;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);

/** @var Explorer $database */
$database = $integration->database;
$pdo = $database->getConnection()->getPdo();

$legacyOrders = (int) $pdo->query(
    "SELECT COUNT(*) FROM shop_order WHERE placed_at IS NOT NULL AND tax_snapshot_status = 'LEGACY_UNAVAILABLE'",
)->fetchColumn();
$placedOrders = (int) $pdo->query(
    'SELECT COUNT(*) FROM shop_order WHERE placed_at IS NOT NULL',
)->fetchColumn();
Assert::same($placedOrders, $legacyOrders, 'Existing placed orders must be explicitly classified as legacy without fabricated tax data.');

$invalidLegacySnapshots = (int) $pdo->query(
    "SELECT COUNT(*)
     FROM shop_order
     WHERE tax_snapshot_status = 'LEGACY_UNAVAILABLE'
       AND (
           tax_snapshot_version IS NOT NULL
           OR tax_context_snapshot IS NOT NULL
           OR tax_resolution_snapshot IS NOT NULL
           OR tax_snapshot_hash IS NOT NULL
           OR tax_snapshot_created_at IS NOT NULL
       )",
)->fetchColumn();
Assert::same(0, $invalidLegacySnapshots);

$tableCount = (int) $pdo->query(
    "SELECT COUNT(*)
     FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_TYPE = 'BASE TABLE'
       AND TABLE_NAME <> 'migrations'",
)->fetchColumn();
Assert::same(80, $tableCount, 'The application schema has 80 tables, excluding the Nextras migrations tracking table.');

$foreignKeyCount = (int) $pdo->query(
    'SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE()',
)->fetchColumn();
Assert::same(128, $foreignKeyCount, 'The schema inventory includes tax-profile, scenario-catalog, order-snapshot, identifier-audit and stock-reservation foreign keys.');

$marketId = (int) $pdo->query(
    "SELECT id FROM sales_market WHERE code = 'CZ'",
)->fetchColumn();
Assert::true($marketId > 0);

$pdo->beginTransaction();

try {
    $suffix = (string) random_int(10000000, 99999999);
    $publicId = 'TAX' . str_pad($suffix, 23, '0', STR_PAD_LEFT);
    $orderNumber = 'TEST-TAX-' . $suffix;

    $insertOrder = $pdo->prepare(
        'INSERT INTO shop_order (
            public_id,
            order_number,
            customer_id,
            sales_market_id,
            email,
            status,
            is_demo,
            locale,
            currency,
            prices_include_tax,
            subtotal_net_minor,
            adjustments_net_minor,
            tax_total_minor,
            grand_total_minor,
            billing_address,
            shipping_address
        ) VALUES (?, ?, NULL, ?, ?, ?, 0, ?, ?, 1, 0, 0, 0, 0, ?, ?)',
    );
    $insertOrder->execute([
        $publicId,
        $orderNumber,
        $marketId,
        'tax-snapshot-test@example.invalid',
        'draft',
        'cs',
        'CZK',
        '{}',
        '{}',
    ]);
    $orderId = (int) $pdo->lastInsertId();

    $insertItem = $pdo->prepare(
        'INSERT INTO shop_order_item (
            shop_order_id,
            product_id,
            product_variant_id,
            sku,
            product_name,
            variant_label,
            attributes_snapshot,
            quantity,
            base_unit_price_minor,
            options_unit_total_minor,
            tax_rate_bp,
            line_net_minor,
            line_tax_minor,
            line_gross_minor
        ) VALUES (?, NULL, NULL, ?, ?, NULL, NULL, 1.000, 1000, 0, 2100, 1000, 210, 1210)',
    );
    $insertItem->execute([$orderId, 'TAX-TEST-' . $suffix, 'Tax snapshot test item']);
    $itemId = (int) $pdo->lastInsertId();

    $insertAdjustment = $pdo->prepare(
        "INSERT INTO shop_order_adjustment (
            shop_order_id,
            type,
            code,
            title,
            amount_net_minor,
            amount_tax_minor,
            amount_gross_minor,
            tax_rate_bp
        ) VALUES (?, 'shipping', 'test-shipping', 'Test shipping', 100, 21, 121, 2100)",
    );
    $insertAdjustment->execute([$orderId]);
    $adjustmentId = (int) $pdo->lastInsertId();

    $context = json_encode([
        'schemaVersion' => 1,
        'marketCode' => 'CZ',
        'currency' => 'CZK',
        'taxPoint' => '2026-12-03',
    ], JSON_THROW_ON_ERROR);
    $resolution = json_encode([
        'schemaVersion' => 1,
        'regimeCode' => 'DOMESTIC_B2C',
        'jurisdictionCode' => 'CZ',
        'taxTreatmentCode' => 'STANDARD',
    ], JSON_THROW_ON_ERROR);
    $hash = hash('sha256', $context . $resolution, true);
    $createdAt = (new DateTimeImmutable())->format('Y-m-d H:i:s');

    $insertComponent = $pdo->prepare(
        'INSERT INTO shop_order_tax_component (
            shop_order_id,
            shop_order_item_id,
            shop_order_adjustment_id,
            component_no,
            supply_group_key,
            supply_role,
            jurisdiction_code,
            tax_regime_code,
            tax_treatment_code,
            tax_class_code_snapshot,
            tax_profile_code_snapshot,
            tax_profile_version_no,
            tax_rule_code_snapshot,
            tax_point_date,
            tax_rate_bp,
            tax_included,
            taxable_net_minor,
            tax_minor,
            gross_minor
        ) VALUES (?, ?, NULL, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
    );
    $insertComponent->execute([
        $orderId,
        $itemId,
        '01J00000000000000000000001',
        'MAIN_SUPPLY',
        'CZ',
        'DOMESTIC',
        'STANDARD',
        'STANDARD',
        'default-cz',
        1,
        'CZ-STANDARD-2026',
        '2026-12-03',
        2100,
        1,
        1000,
        210,
        1210,
    ]);

    $insertAdjustmentComponent = $pdo->prepare(
        'INSERT INTO shop_order_tax_component (
            shop_order_id,
            shop_order_item_id,
            shop_order_adjustment_id,
            component_no,
            supply_group_key,
            supply_role,
            jurisdiction_code,
            tax_regime_code,
            tax_treatment_code,
            tax_class_code_snapshot,
            tax_profile_code_snapshot,
            tax_profile_version_no,
            tax_rule_code_snapshot,
            tax_point_date,
            tax_rate_bp,
            tax_included,
            taxable_net_minor,
            tax_minor,
            gross_minor
        ) VALUES (?, NULL, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
    );
    $insertAdjustmentComponent->execute([
        $orderId,
        $adjustmentId,
        '01J00000000000000000000002',
        'ANCILLARY_TO_MAIN',
        'CZ',
        'DOMESTIC',
        'STANDARD',
        'STANDARD',
        'default-cz',
        1,
        'CZ-STANDARD-2026',
        '2026-12-03',
        2100,
        1,
        100,
        21,
        121,
    ]);

    $placeOrder = $pdo->prepare(
        "UPDATE shop_order
         SET subtotal_net_minor = 1000,
             adjustments_net_minor = 100,
             tax_total_minor = 231,
             grand_total_minor = 1331,
             tax_snapshot_status = 'COMPLETE',
             tax_snapshot_version = 1,
             tax_context_snapshot = ?,
             tax_resolution_snapshot = ?,
             tax_snapshot_hash = ?,
             tax_snapshot_created_at = ?,
             placed_at = CURRENT_TIMESTAMP
         WHERE id = ?",
    );
    $placeOrder->execute([$context, $resolution, $hash, $createdAt, $orderId]);

    Assert::same(
        2,
        (int) $pdo->query(
            'SELECT COUNT(*) FROM shop_order_tax_component WHERE shop_order_id = ' . $orderId,
        )->fetchColumn(),
    );

    $snapshotMutation = null;

    try {
        $pdo->prepare(
            "UPDATE shop_order
             SET tax_resolution_snapshot = JSON_OBJECT('schemaVersion', 2)
             WHERE id = ?",
        )->execute([$orderId]);
    } catch (PDOException $exception) {
        $snapshotMutation = $exception;
    }

    Assert::true($snapshotMutation instanceof PDOException, 'A placed order tax snapshot must be immutable.');
    Assert::same('45000', (string) $snapshotMutation->getCode());

    $componentMutation = null;

    try {
        $pdo->prepare(
            'UPDATE shop_order_tax_component SET tax_minor = 211 WHERE shop_order_id = ? AND shop_order_item_id = ?',
        )->execute([$orderId, $itemId]);
    } catch (PDOException $exception) {
        $componentMutation = $exception;
    }

    Assert::true($componentMutation instanceof PDOException, 'A placed order tax component must be immutable.');
    Assert::same('45000', (string) $componentMutation->getCode());

    $componentDelete = null;

    try {
        $pdo->prepare(
            'DELETE FROM shop_order_tax_component WHERE shop_order_id = ? AND shop_order_adjustment_id = ?',
        )->execute([$orderId, $adjustmentId]);
    } catch (PDOException $exception) {
        $componentDelete = $exception;
    }

    Assert::true($componentDelete instanceof PDOException, 'A placed order tax component cannot be deleted.');
    Assert::same('45000', (string) $componentDelete->getCode());

    // Druhá objednávka: i s kompletní hlavičkou nelze uzavřít položku bez komponent.
    $publicId2 = 'TAX' . str_pad((string) random_int(10000000, 99999999), 23, '0', STR_PAD_LEFT);
    $orderNumber2 = 'TM-' . $suffix;
    $insertOrder->execute([
        $publicId2,
        $orderNumber2,
        $marketId,
        'tax-snapshot-test@example.invalid',
        'draft',
        'cs',
        'CZK',
        '{}',
        '{}',
    ]);
    $missingOrderId = (int) $pdo->lastInsertId();
    $insertItem->execute([$missingOrderId, 'TAX-MISSING-' . $suffix, 'Missing tax component item']);

    $missingComponentError = null;

    try {
        $pdo->prepare(
            "UPDATE shop_order
             SET subtotal_net_minor = 1000,
                 adjustments_net_minor = 0,
                 tax_total_minor = 210,
                 grand_total_minor = 1210,
                 tax_snapshot_status = 'COMPLETE',
                 tax_snapshot_version = 1,
                 tax_context_snapshot = ?,
                 tax_resolution_snapshot = ?,
                 tax_snapshot_hash = ?,
                 tax_snapshot_created_at = ?,
                 placed_at = CURRENT_TIMESTAMP
             WHERE id = ?",
        )->execute([$context, $resolution, $hash, $createdAt, $missingOrderId]);
    } catch (PDOException $exception) {
        $missingComponentError = $exception;
    }

    Assert::true($missingComponentError instanceof PDOException, 'Every order item must have a matching tax component before placement.');
    Assert::same('45000', (string) $missingComponentError->getCode());

    // Třetí objednávka: komponenta s chybným základem/částkou nesmí projít.
    $publicId3 = 'TAX' . str_pad((string) random_int(10000000, 99999999), 23, '0', STR_PAD_LEFT);
    $orderNumber3 = 'TXM-' . $suffix;
    $insertOrder->execute([
        $publicId3,
        $orderNumber3,
        $marketId,
        'tax-snapshot-test@example.invalid',
        'draft',
        'cs',
        'CZK',
        '{}',
        '{}',
    ]);
    $mismatchOrderId = (int) $pdo->lastInsertId();
    $insertItem->execute([$mismatchOrderId, 'TAX-MISMATCH-' . $suffix, 'Mismatched tax component item']);
    $mismatchItemId = (int) $pdo->lastInsertId();

    $insertComponent->execute([
        $mismatchOrderId,
        $mismatchItemId,
        '01J00000000000000000000003',
        'MAIN_SUPPLY',
        'CZ',
        'DOMESTIC',
        'STANDARD',
        'STANDARD',
        'default-cz',
        1,
        'CZ-STANDARD-2026',
        '2026-12-03',
        2100,
        1,
        1000,
        209,
        1209,
    ]);

    $mismatchError = null;

    try {
        $pdo->prepare(
            "UPDATE shop_order
             SET subtotal_net_minor = 1000,
                 adjustments_net_minor = 0,
                 tax_total_minor = 210,
                 grand_total_minor = 1210,
                 tax_snapshot_status = 'COMPLETE',
                 tax_snapshot_version = 1,
                 tax_context_snapshot = ?,
                 tax_resolution_snapshot = ?,
                 tax_snapshot_hash = ?,
                 tax_snapshot_created_at = ?,
                 placed_at = CURRENT_TIMESTAMP
             WHERE id = ?",
        )->execute([$context, $resolution, $hash, $createdAt, $mismatchOrderId]);
    } catch (PDOException $exception) {
        $mismatchError = $exception;
    }

    Assert::true($mismatchError instanceof PDOException, 'A component breakdown must match the order item tax amounts.');
    Assert::same('45000', (string) $mismatchError->getCode());

    // FK vynucuje, že zdroj komponenty patří do stejné objednávky.
    $crossOrderError = null;

    try {
        $insertComponent->execute([
            $mismatchOrderId,
            $itemId,
            '01J00000000000000000000004',
            'MAIN_SUPPLY',
            'CZ',
            'DOMESTIC',
            'STANDARD',
            'STANDARD',
            'default-cz',
            1,
            'CZ-STANDARD-2026',
            '2026-12-03',
            2100,
            1,
            1000,
            210,
            1210,
        ]);
    } catch (PDOException $exception) {
        $crossOrderError = $exception;
    }

    Assert::true($crossOrderError instanceof PDOException, 'A tax component cannot reference an item from another order.');
    Assert::same('23000', (string) $crossOrderError->getCode());
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo "OK\n";
?>
--EXPECT--
OK
