--TEST--
Demo data contains complete bilingual product text, immutable order snapshots, opening stock movements and system translations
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

// Každý demo produkt musí mít úplný český i anglický text včetně SEO polí.
$productTranslations = (int) $pdo->query(
    "SELECT COUNT(*)
       FROM product_translation pt
       INNER JOIN product p ON p.id = pt.product_id
      WHERE p.code IN ('tshirt-printed', 'usb-c-cable', 'gan-charger')
        AND pt.locale IN ('cs', 'en')
        AND CHAR_LENGTH(TRIM(pt.short_description)) >= 40
        AND CHAR_LENGTH(TRIM(pt.description)) >= 100
        AND pt.meta_title IS NOT NULL
        AND CHAR_LENGTH(TRIM(pt.meta_title)) > 0
        AND pt.meta_description IS NOT NULL
        AND CHAR_LENGTH(TRIM(pt.meta_description)) >= 40",
)->fetchColumn();

Assert::same(6, $productTranslations, 'All three demo products must have complete cs/en descriptions and SEO metadata.');

$orders = $pdo->query(
    "SELECT id, order_number, currency, locale, placed_at, is_demo,
            adjustments_net_minor, subtotal_net_minor, tax_total_minor, grand_total_minor,
            JSON_CONTAINS_PATH(billing_address, 'all',
                '$.name', '$.street', '$.city', '$.postal_code', '$.country_code') AS billing_complete,
            JSON_CONTAINS_PATH(shipping_address, 'all',
                '$.name', '$.street', '$.city', '$.postal_code', '$.country_code') AS shipping_complete
       FROM shop_order
      WHERE order_number IN ('2026-000003', '2026-000004')
      ORDER BY order_number",
)->fetchAll(PDO::FETCH_ASSOC);

Assert::same(2, count($orders), 'Both complete demo orders must exist.');

$expectedOrders = [
    '2026-000003' => ['CZK', 'cs', 42893, 9835, 11072, 63800, 1],
    '2026-000004' => ['EUR', 'en', 4288, 240, 950, 5478, 2],
];

foreach ($orders as $order) {
    $expected = $expectedOrders[$order['order_number']] ?? null;
    Assert::notSame(null, $expected, 'Unexpected demo order number.');
    Assert::same($expected[0], $order['currency']);
    Assert::same($expected[1], $order['locale']);
    Assert::notSame(null, $order['placed_at'], 'Demo order must be closed only after its snapshots are complete.');
    Assert::same(1, (int) $order['is_demo'], 'Every explicitly seeded demo order must be classified as demo.');
    Assert::same(1, (int) $order['billing_complete'], 'Billing address snapshot must contain all required address fields.');
    Assert::same(1, (int) $order['shipping_complete'], 'Shipping address snapshot must contain all required address fields.');
    Assert::same($expected[2], (int) $order['subtotal_net_minor']);
    Assert::same($expected[3], (int) $order['adjustments_net_minor']);
    Assert::same($expected[4], (int) $order['tax_total_minor']);
    Assert::same($expected[5], (int) $order['grand_total_minor']);

    $items = $pdo->prepare(
        'SELECT COUNT(*) AS item_count,
                SUM(line_net_minor) AS line_net,
                SUM(line_tax_minor) AS line_tax,
                SUM(line_gross_minor) AS line_gross,
                SUM(line_gross_minor - line_net_minor - line_tax_minor) AS invalid_lines,
                SUM(attributes_snapshot IS NULL) AS missing_attributes
           FROM shop_order_item
          WHERE shop_order_id = ?',
    );
    $items->execute([(int) $order['id']]);
    $itemTotals = $items->fetch(PDO::FETCH_ASSOC);

    Assert::same($expected[6], (int) $itemTotals['item_count']);
    Assert::same($expected[2], (int) $itemTotals['line_net']);
    Assert::same($expected[4] - ($order['order_number'] === '2026-000003' ? 2065 : 50), (int) $itemTotals['line_tax']);
    Assert::same(0, (int) $itemTotals['invalid_lines']);
    Assert::same(0, (int) $itemTotals['missing_attributes']);

    $adjustments = $pdo->prepare(
        'SELECT SUM(amount_net_minor) AS net_total,
                SUM(amount_tax_minor) AS tax_total,
                SUM(amount_gross_minor) AS gross_total
           FROM shop_order_adjustment
          WHERE shop_order_id = ?',
    );
    $adjustments->execute([(int) $order['id']]);
    $adjustmentTotals = $adjustments->fetch(PDO::FETCH_ASSOC);

    Assert::same($expected[3], (int) $adjustmentTotals['net_total']);
    Assert::same($order['order_number'] === '2026-000003' ? 2065 : 50, (int) $adjustmentTotals['tax_total']);
    Assert::same(
        $expected[3] + (int) $adjustmentTotals['tax_total'],
        (int) $adjustmentTotals['gross_total'],
    );
}

// Všechny čtyři objednávky z obou generací demo seedu musí být označeny.
$classifiedDemoOrders = (int) $pdo->query(
    "SELECT COUNT(*)
       FROM shop_order
      WHERE order_number IN ('2026-000001', '2026-000002', '2026-000003', '2026-000004')
        AND is_demo = 1",
)->fetchColumn();
Assert::same(4, $classifiedDemoOrders, 'All seeded sample orders must be explicitly classified as demo.');

// Volby produktu jsou uloženy jako součást historického snapshotu, nikoli odkaz na aktuální katalog.
$optionCount = (int) $pdo->query(
    "SELECT COUNT(*)
       FROM shop_order_item_option option_snapshot
       INNER JOIN shop_order_item item ON item.id = option_snapshot.shop_order_item_id
       INNER JOIN shop_order order_snapshot ON order_snapshot.id = item.shop_order_id
      WHERE order_snapshot.order_number = '2026-000003'",
)->fetchColumn();
Assert::same(1, $optionCount, 'The T-shirt order must preserve its selected print option.');

// Každá varianta s kladnou počáteční zásobou musí mít právě jeden příjem.
$expectedOpeningMovementCount = (int) $pdo->query(
    "SELECT COUNT(*)
       FROM stock_item stock
       INNER JOIN product_variant variant ON variant.id = stock.product_variant_id
       INNER JOIN product product ON product.id = variant.product_id
      WHERE product.code IN ('tshirt-printed', 'usb-c-cable', 'gan-charger')
        AND stock.quantity_on_hand > 0",
)->fetchColumn();

$openingMovementCount = (int) $pdo->query(
    "SELECT COUNT(*)
       FROM stock_movement movement
       INNER JOIN product_variant variant ON variant.id = movement.product_variant_id
       INNER JOIN product product ON product.id = variant.product_id
      WHERE movement.reference_type = 'demo_opening_balance'
        AND product.code IN ('tshirt-printed', 'usb-c-cable', 'gan-charger')",
)->fetchColumn();

Assert::same(
    $expectedOpeningMovementCount,
    $openingMovementCount,
    'Every demo variant with positive opening stock must have exactly one receipt movement.',
);

// Počáteční demo stav je neměnný seed. Aktuální stav se ale může legitimně
// lišit kvůli pozdějším administrátorským příjmům, vratkám a úpravám.
// Proto ověřujeme seed proti původnímu číselníku a současný stav proti celé
// append-only účetní historii, nikoli proti původnímu množství.
$expectedOpeningBalances = [
    1 => '25.000',
    2 => '40.000',
    3 => '30.000',
    4 => '20.000',
    6 => '15.000',
    7 => '100.000',
    8 => '80.000',
    9 => '60.000',
    10 => '120.000',
    11 => '90.000',
    12 => '35.000',
    13 => '50.000',
    15 => '12.000',
];

$openingRows = $pdo->query(
    "SELECT movement.product_variant_id, CAST(movement.delta AS CHAR) AS opening_delta
       FROM stock_movement movement
       INNER JOIN product_variant variant ON variant.id = movement.product_variant_id
       INNER JOIN product product ON product.id = variant.product_id
      WHERE movement.reference_type = 'demo_opening_balance'
        AND product.code IN ('tshirt-printed', 'usb-c-cable', 'gan-charger')",
)->fetchAll(PDO::FETCH_ASSOC);

$actualOpeningBalances = [];
foreach ($openingRows as $openingRow) {
    $variantId = (int) $openingRow['product_variant_id'];
    Assert::false(isset($actualOpeningBalances[$variantId]), 'Each demo variant must have exactly one opening movement.');
    $actualOpeningBalances[$variantId] = number_format((float) $openingRow['opening_delta'], 3, '.', '');
}
ksort($actualOpeningBalances);
ksort($expectedOpeningBalances);
Assert::same($expectedOpeningBalances, $actualOpeningBalances, 'Opening movements must match the immutable demo seed quantities.');

$stockLedgerMismatches = (int) $pdo->query(
    "SELECT COUNT(*)
       FROM stock_item stock
       INNER JOIN product_variant variant ON variant.id = stock.product_variant_id
       INNER JOIN product product ON product.id = variant.product_id
       LEFT JOIN (
           SELECT product_variant_id, SUM(delta) AS movement_total
             FROM stock_movement
            GROUP BY product_variant_id
       ) ledger ON ledger.product_variant_id = stock.product_variant_id
      WHERE product.code IN ('tshirt-printed', 'usb-c-cable', 'gan-charger')
        AND stock.quantity_on_hand <> COALESCE(ledger.movement_total, 0)",
)->fetchColumn();
Assert::same(0, $stockLedgerMismatches, 'Current physical stock must reconcile to the complete movement ledger.');

$invalidManualActors = (int) $pdo->query(
    "SELECT COUNT(*)
       FROM stock_movement
      WHERE reference_type <> 'demo_opening_balance'
        AND reason IN ('receipt', 'return', 'adjustment')
        AND (actor_type <> 'admin' OR admin_user_id IS NULL)",
)->fetchColumn();
Assert::same(0, $invalidManualActors, 'Every manual stock movement must identify its administrator actor.');

// Systémové texty jsou dostupné v obou základních jazycích.
$systemTranslations = (int) $pdo->query(
    "SELECT COUNT(*)
       FROM (
           SELECT locale, message_key, message_text
             FROM catalog_message_translation
            WHERE message_key IN ('button.view_details', 'stock.in_stock', 'stock.out_of_stock')
           UNION ALL
           SELECT locale, message_key, message_text
             FROM cart_message_translation
            WHERE message_key IN ('empty.title', 'empty.message')
           UNION ALL
           SELECT locale, message_key, message_text
             FROM checkout_message_translation
            WHERE message_key IN ('button.place_order', 'confirmation.title', 'confirmation.message')
       ) system_translations
      WHERE locale IN ('cs', 'en')
        AND CHAR_LENGTH(TRIM(message_text)) > 0",
)->fetchColumn();
Assert::same(16, $systemTranslations, 'All seeded system messages must have Czech and English values.');

echo "OK\n";
?>
--EXPECT--
OK
