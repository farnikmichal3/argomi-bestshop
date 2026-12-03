--TEST--
Catalog demo product 5 is a localized custom mug with required text and priced customer choices
--FILE--
<?php

use App\Modules\Catalog\Application\OptionResolver;
use App\Modules\Catalog\Application\ProductCustomerOptionQueryService;
use App\Modules\Catalog\Application\ProductDetailService;
use App\Modules\Market\Api\MarketFacade;
use App\Shared\Domain\Money\Currency;
use App\Shared\Domain\Locale\Locale;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$marketContext = $integration->container->getByType(MarketFacade::class)->resolveContext('CZ', new Currency('CZK', 2));

/** @var ProductDetailService $details */
$details = $integration->container->getByType(ProductDetailService::class);
/** @var ProductCustomerOptionQueryService $optionReader */
$optionReader = $integration->container->getByType(ProductCustomerOptionQueryService::class);
/** @var OptionResolver $optionResolver */
$optionResolver = $integration->container->getByType(OptionResolver::class);

$productRow = $integration->database->table('product')
    ->where('code', 'mug-custom-print')
    ->fetch();

Assert::notNull($productRow, 'Demo product 5 must be present in the seeded catalog.');
$productId = (int) $productRow->id;

$czech = $details->getById($productId, Locale::fromString('cs'));
Assert::notNull($czech);
Assert::same('Hrnek s vlastním potiskem', $czech->translation?->name);
Assert::count(1, $czech->variants);
Assert::same('MUG-CUSTOM-PRINT', $czech->variants[0]->sku);
Assert::true($czech->variants[0]->isDefault);
Assert::same([], $czech->variants[0]->attributeValues);

$english = $details->getById($productId, Locale::fromString('en'));
Assert::notNull($english);
Assert::same('Custom Printed Mug', $english->translation?->name);

$options = $optionReader->findForProduct($productId);
Assert::notNull($options);
Assert::count(3, $options->options);

$printPlacement = $options->options[0];
$printText = $options->options[1];
$giftWrap = $options->options[2];

Assert::same('print_placement', $printPlacement->code);
Assert::same('choice', $printPlacement->type);
Assert::true($printPlacement->isRequired);
Assert::same('Umístění potisku', $printPlacement->translations['cs']);
Assert::same('Print placement', $printPlacement->translations['en']);
Assert::count(2, $printPlacement->values);
Assert::same('Oboustranný potisk', $printPlacement->values[1]->translations['cs']);

Assert::same('print_text', $printText->code);
Assert::same('text', $printText->type);
Assert::true($printText->isRequired);
Assert::same('Vlastní text potisku', $printText->translations['cs']);
Assert::same('Custom print text', $printText->translations['en']);
Assert::count(0, $printText->values);

Assert::same('gift_wrap', $giftWrap->code);
Assert::same('choice', $giftWrap->type);
Assert::false($giftWrap->isRequired);
Assert::same('Dárkové balení', $giftWrap->translations['cs']);
Assert::same('Gift wrapping', $giftWrap->translations['en']);

$selected = $optionResolver->resolve($productId, [
    ['optionId' => $printPlacement->id, 'valueId' => $printPlacement->values[1]->id],
    ['optionId' => $printText->id, 'textValue' => '  Všechno nejlepší!  '],
    ['optionId' => $giftWrap->id, 'valueId' => $giftWrap->values[1]->id],
]);

Assert::notNull($selected);
Assert::count(3, $selected->options);
Assert::same('Všechno nejlepší!', $selected->options[1]->textValue);

$prices = $integration->database->table('variant_price')
    ->where('product_variant_id', $czech->variants[0]->id)
    ->where('sales_market_id', $marketContext->marketId)
    ->fetchPairs('currency', 'amount_minor');
Assert::same(24900, (int) $prices['CZK']);
Assert::same(990, (int) $prices['EUR']);

$doubleSidePrices = $integration->database->table('option_value_price')
    ->where('product_option_value_id', $printPlacement->values[1]->id)
    ->where('sales_market_id', $marketContext->marketId)
    ->fetchPairs('currency', 'delta_minor');
Assert::same(5000, (int) $doubleSidePrices['CZK']);
Assert::same(200, (int) $doubleSidePrices['EUR']);

$giftWrapPrices = $integration->database->table('option_value_price')
    ->where('product_option_value_id', $giftWrap->values[1]->id)
    ->where('sales_market_id', $marketContext->marketId)
    ->fetchPairs('currency', 'delta_minor');
Assert::same(2500, (int) $giftWrapPrices['CZK']);
Assert::same(100, (int) $giftWrapPrices['EUR']);

echo "OK\n";
?>
--EXPECT--
OK
