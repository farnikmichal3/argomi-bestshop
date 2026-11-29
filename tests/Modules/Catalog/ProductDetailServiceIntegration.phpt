--TEST--
Catalog product detail service loads localized product data in bounded batch queries
--FILE--
<?php

use App\Modules\Catalog\Application\ProductDetailService;
use App\Shared\Domain\Locale\Locale;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);

/** @var ProductDetailService $service */
$service = $integration->container->getByType(ProductDetailService::class);

$czech = $service->getById(1, Locale::fromString('cs'));

Assert::notNull($czech);
Assert::same(1, $czech->product->id);
Assert::same('Tričko s potiskem', $czech->translation?->name);
Assert::count(6, $czech->variants);
Assert::same('TSHIRT-BK-S', $czech->variants[0]->sku);
Assert::true($czech->variants[0]->isDefault);
Assert::same(180, $czech->variants[0]->weightG);
Assert::count(2, $czech->variants[0]->attributeValues);

$variantValues = [];
foreach ($czech->variants[0]->attributeValues as $value) {
    $variantValues[$value->code] = $value;
}

Assert::same('Barva', $variantValues['color']->name);
Assert::same('black', $variantValues['color']->value);
Assert::same('Černá', $variantValues['color']->label);
Assert::same('Velikost', $variantValues['size']->name);
Assert::same('S', $variantValues['size']->label);

// Obrázky produktu jsou volitelná data; lokální databáze může obsahovat vlastní přiřazení.
Assert::true(is_array($czech->images));
if ($czech->images !== []) {
    Assert::same(1, $czech->images[0]->mediaAssetId);
}
Assert::same([], $czech->attributes);
Assert::same([], $czech->relations);

Assert::count(2, $czech->options);
Assert::same('print', $czech->options[0]->code);
Assert::same('Potisk', $czech->options[0]->name);
Assert::true($czech->options[0]->isRequired);
Assert::count(2, $czech->options[0]->values);
Assert::same('Vlastní potisk', $czech->options[0]->values[1]->label);
Assert::same('print_text', $czech->options[1]->code);
Assert::same('Text potisku', $czech->options[1]->name);
Assert::same([], $czech->options[1]->values);

$english = $service->getById(1, Locale::fromString('en'));
Assert::notNull($english);
Assert::same('Printed T-shirt', $english->translation?->name);
Assert::same('Color', $english->variants[0]->attributeValues[0]->name);

$charger = $service->getById(3, Locale::fromString('cs'));
Assert::notNull($charger);
Assert::same(3, $charger->product->id);
Assert::same('GaN nabíječka', $charger->translation?->name);
Assert::count(4, $charger->variants);
$chargerSkus = array_map(static fn ($variant): string => $variant->sku, $charger->variants);
sort($chargerSkus, SORT_STRING);
Assert::same(
    ['GAN-1X65-WH', 'GAN-2X100-BK', 'GAN-2X65-BK', 'GAN-3X100-BK'],
    $chargerSkus,
);
Assert::count(1, $charger->attributes);
Assert::same('gan', $charger->attributes[0]->code);
Assert::same('Technologie GaN', $charger->attributes[0]->name);
Assert::same('1.000000', $charger->attributes[0]->value);
Assert::count(1, $charger->relations);
Assert::same(2, $charger->relations[0]->productId);
Assert::same('usb-c-cable', $charger->relations[0]->productCode);
Assert::same('accessory', $charger->relations[0]->type);
Assert::same('USB-C kabel', $charger->relations[0]->translation?->name);

$englishCharger = $service->getById(3, Locale::fromString('en'));
Assert::notNull($englishCharger);
Assert::same('GaN charger', $englishCharger->translation?->name);
Assert::count(4, $englishCharger->variants);

$cable = $service->getById(2, Locale::fromString('cs'));
Assert::notNull($cable);
Assert::same(2, $cable->product->id);
Assert::same('USB-C kabel', $cable->translation?->name);
Assert::count(5, $cable->variants);
$cableSkus = array_map(static fn ($variant): string => $variant->sku, $cable->variants);
sort($cableSkus, SORT_STRING);
Assert::same(
    ['CABLE-CA-1M-BK', 'CABLE-CA-2M-BK', 'CABLE-CC-1M-BK', 'CABLE-CC-2M-BK', 'CABLE-CC-2M-WH'],
    $cableSkus,
);

$defaultCableVariant = $cable->variants[0];
Assert::same('CABLE-CC-1M-BK', $defaultCableVariant->sku);
Assert::count(3, $defaultCableVariant->attributeValues);
$cableAttributes = [];
foreach ($defaultCableVariant->attributeValues as $value) {
    $cableAttributes[$value->code] = $value;
}
Assert::same('Délka', $cableAttributes['length_m']->name);
Assert::same('Počet konektorů USB-C', $cableAttributes['c_connectors']->name);
Assert::same('Barva', $cableAttributes['color']->name);
Assert::same('Černá', $cableAttributes['color']->label);

$englishCable = $service->getById(2, Locale::fromString('en'));
Assert::notNull($englishCable);
Assert::same('USB-C cable', $englishCable->translation?->name);
Assert::count(5, $englishCable->variants);
$englishCableAttributes = [];
foreach ($englishCable->variants[0]->attributeValues as $value) {
    $englishCableAttributes[$value->code] = $value;
}
Assert::same('Length', $englishCableAttributes['length_m']->name);
Assert::same('Number of USB-C connectors', $englishCableAttributes['c_connectors']->name);
Assert::same('Color', $englishCableAttributes['color']->name);
Assert::same('Black', $englishCableAttributes['color']->label);

Assert::same(null, $service->getById(PHP_INT_MAX, Locale::fromString('cs')));
Assert::exception(
    static fn () => $service->getById(0, Locale::fromString('cs')),
    InvalidArgumentException::class,
);

echo "OK\n";
?>
--EXPECT--
OK
