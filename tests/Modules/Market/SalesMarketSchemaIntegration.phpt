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

echo "OK\n";
?>
--EXPECT--
OK
