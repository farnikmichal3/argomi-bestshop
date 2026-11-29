<?php

declare(strict_types=1);

use Nette\Database\Explorer;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);
require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);

/** @var Explorer $database */
$database = $integration->database;

$messageKeys = [
    'products.images.title',
    'products.images.description',
    'products.images.manage',
    'products.images.empty',
    'products.images.primary',
    'products.images.product_level',
    'products.images.variant',
    'products.images.form.title',
    'products.images.form.image',
    'products.images.form.alt_text',
    'products.images.form.sort_order',
    'products.images.form.action',
    'products.images.form.action.update',
    'products.images.form.action.primary',
    'products.images.form.action.remove',
    'products.images.form.submit',
    'products.images.form.error.invalid',
    'products.images.form.removed',
    'products.images.form.primary_set',
    'products.images.form.updated',
];

foreach (['cs', 'en'] as $locale) {
    foreach ($messageKeys as $messageKey) {
        $row = $database->table('catalog_message_translation')
            ->where('message_key', $messageKey)
            ->where('locale', $locale)
            ->fetch();

        Assert::notNull(
            $row,
            sprintf('Catalog message "%s" must have a %s translation.', $messageKey, $locale),
        );
        Assert::same('core', $row->source);
        Assert::same(0, (int) $row->is_customized);
    }
}

$defaultLanguage = $database->table('language')->where('is_default', 1)->where('is_active', 1)->fetch();
Assert::notNull($defaultLanguage);
foreach ($database->table('product_image')->where('alt_text IS NOT NULL')->fetchAll() as $image) {
    // Starší běhy testu životního cyklu ponechaly archivované testovací produkty
    // v DB záměrně kvůli ověření nevratné archivace. Jejich původní fixture
    // před zavedením ALT překladů neměly lokalizované řádky; nový test životního
    // cyklu už jejich vznik i kopírování pokrývá samostatně.
    $product = $database->table('product')->get($image->product_id);
    Assert::notNull($product);
    if (str_starts_with((string) $product->code, 'f5-25-source-')) {
        continue;
    }

    $translation = $database->table('product_image_alt_translation')
        ->where('product_image_id', $image->id)
        ->where('locale', $defaultLanguage->code)
        ->fetch();
    Assert::notNull($translation, 'Existing ALT text must be migrated to the default language.');
    Assert::same($image->alt_text, $translation->alt_text);
}

echo "OK\n";
?>
--EXPECT--
OK
