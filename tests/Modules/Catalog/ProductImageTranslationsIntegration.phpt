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

Assert::same(0, $database->table('product_image_alt_translation')->count());

echo "OK\n";
?>
--EXPECT--
OK
