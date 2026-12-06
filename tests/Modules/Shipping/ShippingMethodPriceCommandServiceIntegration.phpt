--TEST--
ShippingMethodPriceCommandService writes exact-market prices and append-only history atomically
--FILE--
<?php

use App\\Modules\\Market\\Api\\MarketFacade;
use App\\Modules\\Shipping\\Api\\ShippingFacade;
use App\\Modules\\Shipping\\Api\\ShippingMethodUnavailableException;
use App\\Shared\\Domain\\Money\\Currency;
use App\\Modules\\Market\\Api\\Dto\\MarketContext;
use Tests\\Support\\IntegrationTestBootstrap;
use Tester\\Assert;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$shipping = $integration->container->getByType(ShippingFacade::class);
$markets = $integration->container->getByType(MarketFacade::class);
$database = $integration->database;
$connection = $database->getConnection();

$connection->beginTransaction();

try {
    $context = $markets->resolveContext('CZ', new Currency('CZK', 2));
    $admin = $database->table('admin_user')->insert([
        'email' => 'shipping-writer-test-' . bin2hex(random_bytes(6)) . '@example.invalid',
        'password_hash' => password_hash('not-a-real-login-password', PASSWORD_DEFAULT),
        'status' => 'active',
    ]);
    $adminId = (int) $admin->getPrimary();
    $role = $database->table('admin_role')->where('code', 'shipping_manager')->fetch();
    Assert::notNull($role);
    $database->table('admin_user_role')->insert([
        'admin_user_id' => $adminId,
        'admin_role_id' => (int) $role->id,
    ]);

    $method = $database->table('shipping_method')->insert([
        'code' => 'shipping-write-test-' . bin2hex(random_bytes(3)),
        'tax_class_id' => 1,
        'is_active' => 1,
        'sort_order' => 999,
    ]);
    $methodId = (int) $method->getPrimary();

    $before = $database->table('shipping_method_price_history')
        ->where('shipping_method_id', $methodId)
        ->where('sales_market_id', $context->marketId)
        ->where('currency', 'CZK')
        ->count('*');

    $saved = $shipping->saveMethodPrice($methodId, $context, 12900, true, 150000, $adminId, 'Počáteční testovací cena');
    Assert::same(12900, $saved->amount->minorAmount);
    Assert::true($saved->taxIncluded);
    Assert::notNull($saved->freeFromAmount);
    Assert::same(150000, $saved->freeFromAmount->minorAmount);

    $updated = $shipping->saveMethodPrice($methodId, $context, 13900, false, null, $adminId, 'Změna ceny');
    Assert::same(13900, $updated->amount->minorAmount);
    Assert::false($updated->taxIncluded);
    Assert::same(null, $updated->freeFromAmount);

    $unchanged = $shipping->saveMethodPrice($methodId, $context, 13900, false, null, $adminId, 'Bez změny');
    Assert::same(13900, $unchanged->amount->minorAmount);
    Assert::same(
        $before + 2,
        $database->table('shipping_method_price_history')
            ->where('shipping_method_id', $methodId)
            ->where('sales_market_id', $context->marketId)
            ->where('currency', 'CZK')
            ->count('*'),
    );

    $readBack = $shipping->findMethodPrice($methodId, $context);
    Assert::same(13900, $readBack->amount->minorAmount);
    Assert::false($readBack->taxIncluded);
    Assert::same(null, $readBack->freeFromAmount);

    $unauthorized = $database->table('admin_user')->insert([
        'email' => 'shipping-denied-test-' . bin2hex(random_bytes(6)) . '@example.invalid',
        'password_hash' => password_hash('not-a-real-login-password', PASSWORD_DEFAULT),
        'status' => 'active',
    ]);
    Assert::exception(
        static fn () => $shipping->saveMethodPrice($methodId, $context, 100, true, null, (int) $unauthorized->getPrimary()),
        InvalidArgumentException::class,
    );

    Assert::exception(
        static fn () => $shipping->saveMethodPrice($methodId, $context, -1, true, null, $adminId),
        InvalidArgumentException::class,
    );
    Assert::exception(
        static fn () => $shipping->saveMethodPrice($methodId, $context, 100, true, -1, $adminId),
        InvalidArgumentException::class,
    );

    $forgedContext = new MarketContext(
        $context->marketId + 999,
        $context->marketCode,
        $context->countryCode,
        $context->defaultLocale,
        $context->currency,
    );
    Assert::exception(
        static fn () => $shipping->saveMethodPrice($methodId, $forgedContext, 100, true, null, $adminId),
        InvalidArgumentException::class,
    );

    $database->table('shipping_method')->where('id', $methodId)->update(['is_active' => 0]);
    Assert::exception(
        static fn () => $shipping->saveMethodPrice($methodId, $context, 100, true, null, $adminId),
        ShippingMethodUnavailableException::class,
    );

    $history = $database->table('shipping_method_price_history')
        ->where('shipping_method_id', $methodId)
        ->where('sales_market_id', $context->marketId)
        ->where('currency', 'CZK')
        ->fetch();
    Assert::notNull($history);
    Assert::same($adminId, (int) $history->admin_user_id);
    Assert::same('manual', $history->change_source);
    Assert::exception(
        static fn () => $database->table('shipping_method_price_history')->where('id', $history->id)->update(['note' => 'přepsáno']),
        Throwable::class,
    );
    Assert::exception(
        static fn () => $database->table('shipping_method_price_history')->where('id', $history->id)->delete(),
        Throwable::class,
    );
} finally {
    $connection->rollBack();
}

echo "OK\n";
?>
--EXPECT--
OK
