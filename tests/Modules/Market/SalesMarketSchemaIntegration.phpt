--TEST--
Sales markets enforce the approved CZ/DE currency configuration and relational integrity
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

$marketRows = $pdo->query(
    'SELECT code, country_code, default_locale, is_active
     FROM sales_market
     ORDER BY code',
)->fetchAll(PDO::FETCH_ASSOC);
$markets = array_map(
    static fn (array $row): array => [
        'code' => $row['code'],
        'country_code' => $row['country_code'],
        'default_locale' => $row['default_locale'],
        'is_active' => (int) $row['is_active'],
    ],
    $marketRows,
);

Assert::same([
    ['code' => 'CZ', 'country_code' => 'CZ', 'default_locale' => 'cs', 'is_active' => 1],
    ['code' => 'DE', 'country_code' => 'DE', 'default_locale' => null, 'is_active' => 0],
], $markets);

$currencyRows = $pdo->query(
    'SELECT market.code AS market_code, market_currency.currency_code, market_currency.is_default
     FROM sales_market_currency AS market_currency
     INNER JOIN sales_market AS market ON market.id = market_currency.sales_market_id
     ORDER BY market.code, market_currency.currency_code',
)->fetchAll(PDO::FETCH_ASSOC);
$currencies = array_map(
    static fn (array $row): array => [
        'market_code' => $row['market_code'],
        'currency_code' => $row['currency_code'],
        'is_default' => (int) $row['is_default'],
    ],
    $currencyRows,
);

Assert::same([
    ['market_code' => 'CZ', 'currency_code' => 'CZK', 'is_default' => 1],
    ['market_code' => 'CZ', 'currency_code' => 'EUR', 'is_default' => 0],
    ['market_code' => 'DE', 'currency_code' => 'EUR', 'is_default' => 1],
], $currencies);

$globalDefault = $pdo->query(
    'SELECT code FROM currency WHERE is_default = 1',
)->fetchColumn();
Assert::same('CZK', $globalDefault, 'The global ISO currency default remains separate from market defaults.');

$generatedColumn = $pdo->query(
    "SELECT GENERATION_EXPRESSION
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'sales_market_currency'
       AND COLUMN_NAME = 'default_market_id'",
)->fetchColumn();
Assert::true(str_contains(strtolower((string) $generatedColumn), 'is_default'));
Assert::true(str_contains(strtolower((string) $generatedColumn), 'sales_market_id'));

$pdo->beginTransaction();

try {
    $duplicateDefaultError = null;

    try {
        $pdo->exec(
            "UPDATE sales_market_currency
             SET is_default = 1
             WHERE sales_market_id = (SELECT id FROM sales_market WHERE code = 'CZ')
               AND currency_code = 'EUR'",
        );
    } catch (PDOException $exception) {
        $duplicateDefaultError = $exception;
    }

    Assert::true($duplicateDefaultError instanceof PDOException, 'A market cannot have two default currencies.');
    Assert::same('23000', (string) $duplicateDefaultError->getCode());

    $invalidCurrencyError = null;

    try {
        $pdo->exec(
            "INSERT INTO sales_market_currency (sales_market_id, currency_code, is_default)
             SELECT id, 'ZZZ', 0 FROM sales_market WHERE code = 'CZ'",
        );
    } catch (PDOException $exception) {
        $invalidCurrencyError = $exception;
    }

    Assert::true($invalidCurrencyError instanceof PDOException, 'A market currency must exist in the global currency catalog.');
    Assert::same('23000', (string) $invalidCurrencyError->getCode());

    $deleteMarketError = null;

    try {
        $pdo->exec("DELETE FROM sales_market WHERE code = 'CZ'");
    } catch (PDOException $exception) {
        $deleteMarketError = $exception;
    }

    Assert::true($deleteMarketError instanceof PDOException, 'A market referenced by allowed currencies cannot be deleted.');
    Assert::same('23000', (string) $deleteMarketError->getCode());
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

// Obchodní záznamy nesou identitu trhu. Sloupce zůstávají nullable pouze
// po dobu přechodu aplikačních zápisů; všechny dosavadní záznamy už jsou mapované.
$marketTables = [
    'variant_price',
    'variant_price_history',
    'option_value_price',
    'shipping_method_price',
    'cart',
    'shop_order',
];

foreach ($marketTables as $table) {
    $column = $pdo->query(
        "SELECT IS_NULLABLE
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = " . $pdo->quote($table) . "
           AND COLUMN_NAME = 'sales_market_id'",
    )->fetchColumn();

    Assert::same('NO', $column, sprintf('%s must require an explicit sales market.', $table));

    $unmapped = (int) $pdo->query(
        "SELECT COUNT(*) FROM `{$table}` WHERE sales_market_id IS NULL",
    )->fetchColumn();
    Assert::same(0, $unmapped, sprintf('All existing rows in %s must have an explicit market.', $table));
}

$marketScopedUniqueIndexes = [
    'variant_price' => [
        'uq_variant_price' => ['product_variant_id', 'sales_market_id', 'currency'],
    ],
    'variant_price_history' => [
        'uq_price_history_point' => ['product_variant_id', 'sales_market_id', 'currency', 'effective_at'],
    ],
    'option_value_price' => [
        'uq_option_value_price' => ['product_option_value_id', 'sales_market_id', 'currency'],
    ],
    'shipping_method_price' => [
        'uq_shipping_method_price' => ['shipping_method_id', 'sales_market_id', 'currency'],
    ],
];

foreach ($marketScopedUniqueIndexes as $table => $indexes) {
    foreach ($indexes as $indexName => $expectedColumns) {
        $statement = $pdo->prepare(
            'SELECT COLUMN_NAME
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND INDEX_NAME = ?
             ORDER BY SEQ_IN_INDEX',
        );
        $statement->execute([$table, $indexName]);
        Assert::same(
            $expectedColumns,
            $statement->fetchAll(PDO::FETCH_COLUMN),
            sprintf('%s.%s must be unique within the sales market and currency.', $table, $indexName),
        );
    }
}

$nonCzechLegacyPrices = (int) $pdo->query(
    "SELECT COUNT(*)
     FROM (
         SELECT sales_market_id FROM variant_price
         UNION ALL
         SELECT sales_market_id FROM variant_price_history
         UNION ALL
         SELECT sales_market_id FROM option_value_price
         UNION ALL
         SELECT sales_market_id FROM shipping_method_price
     ) AS prices
     INNER JOIN sales_market AS market ON market.id = prices.sales_market_id
     WHERE market.code <> 'CZ'",
)->fetchColumn();
Assert::same(0, $nonCzechLegacyPrices, 'Legacy prices must be assigned to CZ and must not be copied to DE.');

$nonCzechLegacyCarts = (int) $pdo->query(
    "SELECT COUNT(*)
     FROM cart AS carts
     INNER JOIN sales_market AS market ON market.id = carts.sales_market_id
     WHERE market.code <> 'CZ'",
)->fetchColumn();
Assert::same(0, $nonCzechLegacyCarts, 'Every legacy cart must remain on the original CZ storefront.');

$orderMarkets = $pdo->query(
    "SELECT market.code, COUNT(*) AS order_count
     FROM shop_order AS orders
     INNER JOIN sales_market AS market ON market.id = orders.sales_market_id
     GROUP BY market.code
     ORDER BY market.code",
)->fetchAll(PDO::FETCH_KEY_PAIR);
Assert::same(['CZ' => 4], array_map('intval', $orderMarkets), 'The four approved demo orders must map to CZ.');

$invalidMarketCurrencyError = null;
$pdo->beginTransaction();

try {
    $deMarketId = (int) $pdo->query(
        "SELECT id FROM sales_market WHERE code = 'DE'",
    )->fetchColumn();

    try {
        $pdo->exec(
            "UPDATE variant_price
             SET sales_market_id = {$deMarketId}
             WHERE id = (SELECT id FROM (SELECT id FROM variant_price ORDER BY id LIMIT 1) AS candidate)",
        );
    } catch (PDOException $exception) {
        $invalidMarketCurrencyError = $exception;
    }

    Assert::true(
        $invalidMarketCurrencyError instanceof PDOException,
        'A CZK price must not be assigned to DE, where CZK is not an allowed market currency.',
    );
    Assert::same('23000', (string) $invalidMarketCurrencyError->getCode());
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo "OK\n";
?>
--EXPECT--
OK
