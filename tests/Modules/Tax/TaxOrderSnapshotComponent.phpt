--TEST--
TaxOrderSnapshotComponent validates source, codes, ULID group and exact signed accounting amounts
--FILE--
<?php

use App\Modules\Tax\Api\Dto\TaxOrderSnapshotComponent;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$groupKey = '01ARZ3NDEKTSV4RRFFQ69G5FAV';
$component = new TaxOrderSnapshotComponent(
    1,
    'ITEM',
    42,
    $groupKey,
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

Assert::same('ITEM', $component->toSnapshotArray()['source_type']);
Assert::same(42, $component->toSnapshotArray()['source_id']);
Assert::same('2026-12-03', $component->toSnapshotArray()['tax_point_date']);
Assert::same(12100, $component->toSnapshotArray()['gross_minor']);

// SQL dovoluje null profil, ale kód a verze musí být vždy uvedeny společně.
$withoutProfile = new TaxOrderSnapshotComponent(
    1, 'ADJUSTMENT', 9, $groupKey, 'INDEPENDENT_SUPPLY', 'CZ', 'DOMESTIC',
    'STANDARD_RATE', 'SHIPPING_STANDARD', null, null, 'CZ_SHIPPING_V1',
    new DateTimeImmutable('2026-12-03'), 2100, false, 1000, 210, 1210,
);
Assert::same(null, $withoutProfile->toSnapshotArray()['profile_code']);

$invalid = [
    static fn () => new TaxOrderSnapshotComponent(0, 'ITEM', 42, $groupKey, 'MAIN_SUPPLY', 'CZ', 'DOMESTIC', 'STANDARD_RATE', 'GOODS', 'CZ_B2C', 1, 'RULE', new DateTimeImmutable('2026-01-01'), 2100, false, 100, 21, 121),
    static fn () => new TaxOrderSnapshotComponent(65536, 'ITEM', 42, $groupKey, 'MAIN_SUPPLY', 'CZ', 'DOMESTIC', 'STANDARD_RATE', 'GOODS', 'CZ_B2C', 1, 'RULE', new DateTimeImmutable('2026-01-01'), 2100, false, 100, 21, 121),
    static fn () => new TaxOrderSnapshotComponent(1, 'INVALID', 42, $groupKey, 'MAIN_SUPPLY', 'CZ', 'DOMESTIC', 'STANDARD_RATE', 'GOODS', 'CZ_B2C', 1, 'RULE', new DateTimeImmutable('2026-01-01'), 2100, false, 100, 21, 121),
    static fn () => new TaxOrderSnapshotComponent(1, 'ITEM', 0, $groupKey, 'MAIN_SUPPLY', 'CZ', 'DOMESTIC', 'STANDARD_RATE', 'GOODS', 'CZ_B2C', 1, 'RULE', new DateTimeImmutable('2026-01-01'), 2100, false, 100, 21, 121),
    static fn () => new TaxOrderSnapshotComponent(1, 'ITEM', 42, 'invalid', 'MAIN_SUPPLY', 'CZ', 'DOMESTIC', 'STANDARD_RATE', 'GOODS', 'CZ_B2C', 1, 'RULE', new DateTimeImmutable('2026-01-01'), 2100, false, 100, 21, 121),
    static fn () => new TaxOrderSnapshotComponent(1, 'ITEM', 42, $groupKey, 'UNKNOWN', 'CZ', 'DOMESTIC', 'STANDARD_RATE', 'GOODS', 'CZ_B2C', 1, 'RULE', new DateTimeImmutable('2026-01-01'), 2100, false, 100, 21, 121),
    static fn () => new TaxOrderSnapshotComponent(1, 'ITEM', 42, $groupKey, 'MAIN_SUPPLY', 'cz', 'DOMESTIC', 'STANDARD_RATE', 'GOODS', 'CZ_B2C', 1, 'RULE', new DateTimeImmutable('2026-01-01'), 2100, false, 100, 21, 121),
    static fn () => new TaxOrderSnapshotComponent(1, 'ITEM', 42, $groupKey, 'MAIN_SUPPLY', 'CZ', 'DOMESTIC', 'STANDARD_RATE', 'GOODS', 'CZ_B2C', 0, 'RULE', new DateTimeImmutable('2026-01-01'), 2100, false, 100, 21, 121),
    static fn () => new TaxOrderSnapshotComponent(1, 'ITEM', 42, $groupKey, 'MAIN_SUPPLY', 'CZ', 'DOMESTIC', 'STANDARD_RATE', 'GOODS', 'CZ_B2C', null, 'RULE', new DateTimeImmutable('2026-01-01'), 2100, false, 100, 21, 121),
    static fn () => new TaxOrderSnapshotComponent(1, 'ITEM', 42, $groupKey, 'MAIN_SUPPLY', 'CZ', 'DOMESTIC', 'STANDARD_RATE', 'GOODS', 'CZ_B2C', 1, 'RULE', new DateTimeImmutable('2026-01-01'), -1, false, 100, 21, 121),
    static fn () => new TaxOrderSnapshotComponent(1, 'ITEM', 42, $groupKey, 'MAIN_SUPPLY', 'CZ', 'DOMESTIC', 'STANDARD_RATE', 'GOODS', 'CZ_B2C', 1, 'RULE', new DateTimeImmutable('2026-01-01'), 2100, false, 100, 21, 122),
];

foreach ($invalid as $factory) {
    Assert::exception($factory, InvalidArgumentException::class);
}

Assert::exception(
    static fn () => new TaxOrderSnapshotComponent(
        1, 'ITEM', 42, $groupKey, 'MAIN_SUPPLY', 'CZ', 'DOMESTIC', 'STANDARD_RATE',
        'GOODS', 'CZ_B2C', 1, 'RULE', new DateTimeImmutable('2026-01-01'),
        2100, false, PHP_INT_MAX, 1, PHP_INT_MIN,
    ),
    OverflowException::class,
);

echo "OK\n";
?>
--EXPECT--
OK
