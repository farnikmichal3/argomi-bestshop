--TEST--
MarketFacade resolves only explicit active market and allowed currency contexts
--FILE--
<?php

use App\Modules\Market\Api\MarketCurrencyNotAllowedException;
use App\Modules\Market\Api\MarketFacade;
use App\Modules\Market\Api\MarketInactiveException;
use App\Modules\Market\Api\MarketNotFoundException;
use App\Shared\Domain\Money\Currency;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$facade = $integration->container->getByType(MarketFacade::class);
$connection = $integration->database->getConnection();

$connection->beginTransaction();

try {
    $czechEur = $facade->resolveContext('CZ', new Currency('EUR', 2));
    $czechCzk = $facade->resolveContext('CZ', new Currency('CZK', 2));

    $activeOptions = $facade->findActiveCurrencyOptions();
    Assert::same(2, count($activeOptions));
    $activeOptionKeys = array_map(
        static fn ($option): string => $option->marketCode . ':' . $option->currencyCode,
        $activeOptions,
    );
    sort($activeOptionKeys);
    Assert::same(['CZ:CZK', 'CZ:EUR'], $activeOptionKeys);

    // Globálně deaktivovanou měnu nelze použít ani tehdy, když ji trh jinak povoluje.
    $eur = $integration->database->table('currency')->where('code', 'EUR')->fetch();
    Assert::notNull($eur);
    $integration->database->table('currency')->where('code', 'EUR')->update(['is_active' => 0]);
    $onlyCzkOption = $facade->findActiveCurrencyOptions();
    Assert::same(1, count($onlyCzkOption));
    Assert::same('CZK', $onlyCzkOption[0]->currencyCode);
    Assert::exception(
        static fn () => $facade->resolveContext('CZ', new Currency('EUR', 2)),
        InvalidArgumentException::class,
    );
    $integration->database->table('currency')->where('code', 'EUR')->update(['is_active' => 1]);

    Assert::same('CZ', $czechEur->marketCode);
    Assert::same('CZ', $czechEur->countryCode);
    Assert::same('cs', $czechEur->defaultLocale);
    Assert::same('EUR', $czechEur->currency->code);
    Assert::same($czechEur->marketId, $czechCzk->marketId);
    Assert::same('CZK', $czechCzk->currency->code);

    $de = $integration->database->table('sales_market')->where('code', 'DE');
    $de->update([
        'default_locale' => 'cs',
        'is_active' => 1,
    ]);

    $germanEur = $facade->resolveContext('DE', new Currency('EUR', 2));
    Assert::same(3, count($facade->findActiveCurrencyOptions()));
    Assert::same('DE', $germanEur->marketCode);
    Assert::same('DE', $germanEur->countryCode);
    Assert::same('EUR', $germanEur->currency->code);
    Assert::notSame($czechEur->marketId, $germanEur->marketId);

    Assert::exception(
        static fn () => $facade->resolveContext('UNKNOWN', new Currency('EUR', 2)),
        MarketNotFoundException::class,
    );

    $de->update(['is_active' => 0]);
    Assert::exception(
        static fn () => $facade->resolveContext('DE', new Currency('EUR', 2)),
        MarketInactiveException::class,
    );

    Assert::exception(
        static fn () => $facade->resolveContext('CZ', new Currency('ZZZ', 2)),
        InvalidArgumentException::class,
    );

    Assert::exception(
        static fn () => $facade->resolveContext('CZ', new Currency('CZK', 3)),
        InvalidArgumentException::class,
    );

    // USD může existovat v globálním ISO katalogu, ale není automaticky povoleno pro CZ.
    $usd = $integration->database->table('currency')->where('code', 'USD')->fetch();
    if ($usd !== null) {
        $minorUnits = (int) $usd->minor_units;
        Assert::exception(
            static fn () => $facade->resolveContext('CZ', new Currency('USD', $minorUnits)),
            MarketCurrencyNotAllowedException::class,
        );
    }
} finally {
    $connection->rollBack();
}

echo "OK\n";
?>
--EXPECT--
OK
