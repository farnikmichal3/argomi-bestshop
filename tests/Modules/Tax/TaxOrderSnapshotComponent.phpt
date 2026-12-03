--TEST--
TaxOrderSnapshotComponent validates source, legal codes and exact signed accounting amounts
--FILE--
<?php

use App\Modules\Tax\Api\Dto\TaxOrderSnapshotComponent;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$component = new TaxOrderSnapshotComponent(
    1,
    42,
    null,
    '01ARZ3NDEKTSV4RRFFQ69G5FAV',
    'MAIN_SUPPLY',
    'CZ',
    'DOMESTIC',
    'STANDARD_RATE',
    'GOODS_STANDARD',
    'CZ_B2C',
    3,
    'CZ_DOMESTIC_GOODS_V1',
    new DateTimeImmutable('2026-12-03'),
    2100,
    false,
    10000,
    2100,
    12100,
);

Assert::same(42, $component->toSnapshotArray()['order_item_id']);
Assert::same(null, $component->toSnapshotArray()['order_adjustment_id']);
Assert::same('2026-12-03', $component->toSnapshotArray()['tax_point_date']);
Assert::same(12100, $component->toSnapshotArray()['gross_minor']);

$invalid = [
    static fn () => new TaxOrderSnapshotComponent(0, 42, null, '01ARZ3NDEKTSV4RRFFQ69G5FAV', 'MAIN_SUPPLY', 'CZ', 'DOMESTIC', 'STANDARD_RATE', 'GOODS', 'CZ_B2C', 1, 'RULE', new DateTimeImmutable('2026-01-01'), 2100, false, 100, 21, 121),
    static fn () => new TaxOrderSnapshotComponent(1, null, null, 'g', 'MAIN_SUPPLY', 'CZ', 'DOMESTIC', 'STANDARD_RATE', 'GOODS', 'CZ_B2C', 1, 'RULE', new DateTimeImmutable('2026-01-01'), 2100, false, 100, 21, 121),
    static fn () => new TaxOrderSnapshotComponent(1, 42, 7, 'g', 'MAIN_SUPPLY', 'CZ', 'DOMESTIC', 'STANDARD_RATE', 'GOODS', 'CZ_B2C', 1, 'RULE', new DateTimeImmutable('2026-01-01'), 2100, false, 100, 21, 121),
    static fn () => new TaxOrderSnapshotComponent(1, 42, null, 'g', 'UNKNOWN', 'CZ', 'DOMESTIC', 'STANDARD_RATE', 'GOODS', 'CZ_B2C', 1, 'RULE', new DateTimeImmutable('2026-01-01'), 2100, false, 100, 21, 121),
    static fn () => new TaxOrderSnapshotComponent(1, 42, null, 'g', 'MAIN_SUPPLY', 'cz', 'DOMESTIC', 'STANDARD_RATE', 'GOODS', 'CZ_B2C', 1, 'RULE', new DateTimeImmutable('2026-01-01'), 2100, false, 100, 21, 121),
    static fn () => new TaxOrderSnapshotComponent(1, 42, null, 'g', 'MAIN_SUPPLY', 'CZ', 'DOMESTIC', 'STANDARD_RATE', 'GOODS', 'CZ_B2C', 0, 'RULE', new DateTimeImmutable('2026-01-01'), 2100, false, 100, 21, 121),
    static fn () => new TaxOrderSnapshotComponent(1, 42, null, 'g', 'MAIN_SUPPLY', 'CZ', 'DOMESTIC', 'STANDARD_RATE', 'GOODS', 'CZ_B2C', 1, 'RULE', new DateTimeImmutable('2026-01-01'), -1, false, 100, 21, 121),
    static fn () => new TaxOrderSnapshotComponent(1, 42, null, 'g', 'MAIN_SUPPLY', 'CZ', 'DOMESTIC', 'STANDARD_RATE', 'GOODS', 'CZ_B2C', 1, 'RULE', new DateTimeImmutable('2026-01-01'), 2100, false, 100, 21, 122),
];

foreach ($invalid as $factory) {
    Assert::exception($factory, InvalidArgumentException::class);
}

Assert::exception(
    static fn () => new TaxOrderSnapshotComponent(
        1, 42, null, 'g', 'MAIN_SUPPLY', 'CZ', 'DOMESTIC', 'STANDARD_RATE',
        'GOODS', 'CZ_B2C', 1, 'RULE', new DateTimeImmutable('2026-01-01'),
        2100, false, PHP_INT_MAX, 1, PHP_INT_MIN,
    ),
    OverflowException::class,
);

echo "OK\n";
?>
--EXPECT--
OK
