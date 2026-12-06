--TEST--
PriceCommandService writes exact-market prices and append-only history atomically
--FILE--
<?php

use App\Modules\Market\Api\MarketFacade;
use App\Modules\Pricing\Api\PriceWriter;
use App\Shared\Domain\Money\Currency;
use App\Modules\Market\Api\Dto\MarketContext;
use Tests\Support\IntegrationTestBootstrap;
use Tester\Assert;
use Nette\Security\SimpleIdentity;
use Nette\Security\User;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$writer = $integration->container->getByType(PriceWriter::class);
$marketFacade = $integration->container->getByType(MarketFacade::class);
$context = $marketFacade->resolveContext('CZ', new Currency('CZK', 2));
$connection = $integration->database->getConnection();

$connection->beginTransaction();

try {
    $admin = $integration->database->table('admin_user')->insert([
        'email' => 'pricing-writer-test-' . bin2hex(random_bytes(6)) . '@example.invalid',
        'password_hash' => password_hash('not-a-real-login-password', PASSWORD_DEFAULT),
        'status' => 'active',
    ]);
    $adminId = (int) $admin->getPrimary();
    $adminRole = $integration->database->table('admin_role')->where('code', 'admin')->fetch();
    Assert::notNull($adminRole);
    $integration->database->table('admin_user_role')->insert([
        'admin_user_id' => $adminId,
        'admin_role_id' => (int) $adminRole->id,
    ]);

    $user = $integration->container->getByType(User::class);
    $user->login(new SimpleIdentity($adminId, ['admin']));
    Assert::true($user->isLoggedIn());
    Assert::same($adminId, (int) $user->getId());
    Assert::true(in_array('admin', $user->getRoles(), true));

    $variant = $integration->database->table('product_variant')->fetch();
    $optionValue = $integration->database->table('product_option_value')->fetch();
    Assert::notNull($variant);
    Assert::notNull($optionValue);
    $variantId = (int) $variant->id;
    $optionValueId = (int) $optionValue->id;

    $variantHistory = $integration->database->table('variant_price_history')
        ->where('product_variant_id', $variantId)
        ->where('sales_market_id', $context->marketId)
        ->where('currency', 'CZK')
        ->count('*');

    $savedVariant = $writer->saveVariantPrice($variantId, $context, 12345, true, $adminId, 'Testovací změna ceny');
    Assert::same(12345, $savedVariant->amount->minorAmount);
    Assert::true($savedVariant->taxIncluded);

    $updatedVariant = $writer->saveVariantPrice($variantId, $context, 23456, false, $adminId, 'Druhá změna');
    Assert::same(23456, $updatedVariant->amount->minorAmount);
    Assert::false($updatedVariant->taxIncluded);

    $sameVariant = $writer->saveVariantPrice($variantId, $context, 23456, false, $adminId, 'Beze změny');
    Assert::same(23456, $sameVariant->amount->minorAmount);
    Assert::same(
        $variantHistory + 2,
        $integration->database->table('variant_price_history')
            ->where('product_variant_id', $variantId)
            ->where('sales_market_id', $context->marketId)
            ->where('currency', 'CZK')
            ->count('*'),
    );

    $optionHistory = $integration->database->table('option_value_price_history')
        ->where('product_option_value_id', $optionValueId)
        ->where('sales_market_id', $context->marketId)
        ->where('currency', 'CZK')
        ->count('*');

    $savedOption = $writer->saveCustomerOptionPrice($optionValueId, $context, -250, false, $adminId, 'Testovací sleva');
    Assert::same(-250, $savedOption->delta->minorAmount);
    Assert::false($savedOption->taxIncluded);

    $updatedOption = $writer->saveCustomerOptionPrice($optionValueId, $context, 500, true, $adminId);
    Assert::same(500, $updatedOption->delta->minorAmount);
    Assert::true($updatedOption->taxIncluded);
    Assert::same(
        $optionHistory + 2,
        $integration->database->table('option_value_price_history')
            ->where('product_option_value_id', $optionValueId)
            ->where('sales_market_id', $context->marketId)
            ->where('currency', 'CZK')
            ->count('*'),
    );

    Assert::exception(
        static fn () => $writer->saveVariantPrice($variantId, $context, 100, true, 999999999),
        InvalidArgumentException::class,
    );

    $unauthorized = $integration->database->table('admin_user')->insert([
        'email' => 'pricing-denied-test-' . bin2hex(random_bytes(6)) . '@example.invalid',
        'password_hash' => password_hash('not-a-real-login-password', PASSWORD_DEFAULT),
        'status' => 'active',
    ]);
    $unauthorizedId = (int) $unauthorized->getPrimary();
    $user->login(new SimpleIdentity($unauthorizedId, ['admin']));
    Assert::exception(
        static fn () => $writer->saveVariantPrice($variantId, $context, 100, true, $unauthorizedId),
        InvalidArgumentException::class,
    );
    $user->login(new SimpleIdentity($adminId, ['admin']));

    $forgedContext = new MarketContext(
        $context->marketId + 999,
        $context->marketCode,
        $context->countryCode,
        $context->defaultLocale,
        $context->currency,
    );
    Assert::exception(
        static fn () => $writer->saveVariantPrice($variantId, $forgedContext, 100, true, $adminId),
        InvalidArgumentException::class,
    );
} finally {
    $connection->rollBack();
}

echo "OK\n";
?>
--EXPECT--
OK
