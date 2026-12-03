--TEST--
TaxOrderSnapshot validates aggregate tax, canonical hash and sensitive snapshot fields
--FILE--
<?php

use App\Modules\Tax\Api\Dto\TaxOrderSnapshot;
use App\Modules\Tax\Api\Dto\TaxOrderSnapshotComponent;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$first = new TaxOrderSnapshotComponent(
    1, 'ITEM', 42, '01ARZ3NDEKTSV4RRFFQ69G5FAV', 'MAIN_SUPPLY', 'CZ', 'DOMESTIC',
    'STANDARD_RATE', 'GOODS_STANDARD', 'CZ_B2C', 3, 'CZ_DOMESTIC_GOODS_V1',
    new DateTimeImmutable('2026-12-03'), 2100, false, 10000, 2100, 12100,
);
$adjustment = new TaxOrderSnapshotComponent(
    1, 'ADJUSTMENT', 9, '01ARZ3NDEKTSV4RRFFQ69G5FAW', 'INDEPENDENT_SUPPLY', 'CZ', 'DOMESTIC',
    'STANDARD_RATE', 'SHIPPING_STANDARD', 'CZ_B2C', 3, 'CZ_SHIPPING_V1',
    new DateTimeImmutable('2026-12-03'), 2100, false, 1000, 210, 1210,
);

$snapshot = new TaxOrderSnapshot(
    1,
    'CZ',
    'CZK',
    ['tax_point_date' => '2026-12-03', 'seller_country' => 'CZ'],
    ['rule_code' => 'CZ_DOMESTIC_GOODS_V1', 'treatment' => 'STANDARD_RATE'],
    [$first, $adjustment],
    2310,
    new DateTimeImmutable('2026-12-03T10:00:00+00:00'),
);

Assert::same(32, strlen($snapshot->hash()));
Assert::same($snapshot->hash(), (new TaxOrderSnapshot(
    1,
    'CZ',
    'CZK',
    ['seller_country' => 'CZ', 'tax_point_date' => '2026-12-03'],
    ['treatment' => 'STANDARD_RATE', 'rule_code' => 'CZ_DOMESTIC_GOODS_V1'],
    [$adjustment, $first],
    2310,
    new DateTimeImmutable('2026-12-03T10:00:00+00:00'),
))->hash());

Assert::notSame($snapshot->hash(), (new TaxOrderSnapshot(
    1,
    'CZ',
    'EUR',
    ['tax_point_date' => '2026-12-03', 'seller_country' => 'CZ'],
    ['rule_code' => 'CZ_DOMESTIC_GOODS_V1', 'treatment' => 'STANDARD_RATE'],
    [$first, $adjustment],
    2310,
    new DateTimeImmutable('2026-12-03T10:00:00+00:00'),
))->hash());

Assert::same($snapshot->hash(), (new TaxOrderSnapshot(
    1,
    'CZ',
    'CZK',
    ['seller_country' => 'CZ', 'tax_point_date' => '2026-12-03'],
    ['treatment' => 'STANDARD_RATE', 'rule_code' => 'CZ_DOMESTIC_GOODS_V1'],
    [$first, $adjustment],
    2310,
    new DateTimeImmutable('2026-12-03T11:00:00+01:00'),
))->hash());

Assert::notSame($snapshot->hash(), (new TaxOrderSnapshot(
    1,
    'CZ',
    'CZK',
    ['seller_country' => 'CZ', 'tax_point_date' => '2026-12-03'],
    ['treatment' => 'STANDARD_RATE', 'rule_code' => 'CZ_DOMESTIC_GOODS_V1'],
    [$first, $adjustment],
    2310,
    new DateTimeImmutable('2026-12-03T10:00:01+00:00'),
))->hash());

Assert::exception(
    static fn () => new TaxOrderSnapshot(
        65536, 'CZ', 'CZK', ['tax_point_date' => '2026-12-03'],
        ['rule_code' => 'RULE'], [$first, $adjustment], 2310, new DateTimeImmutable('2026-12-03T10:00:00+00:00'),
    ),
    InvalidArgumentException::class,
);

Assert::exception(
    static fn () => new TaxOrderSnapshot(
        1, 'CZ', 'CZK', ['tax_point_date' => '2026-12-03'],
        ['rule_code' => 'RULE'], [$first, $adjustment], 2311, new DateTimeImmutable('2026-12-03T10:00:00+00:00'),
    ),
    InvalidArgumentException::class,
);

Assert::exception(
    static fn () => new TaxOrderSnapshot(
        1, 'CZ', 'CZK', ['vat_number' => 'CZ12345678'],
        ['rule_code' => 'RULE'], [$first], 2100, new DateTimeImmutable('2026-12-03T10:00:00+00:00'),
    ),
    InvalidArgumentException::class,
);

Assert::exception(
    static fn () => new TaxOrderSnapshot(
        1, 'CZ', 'CZK', ['nested' => ['registrationNumber' => '123']],
        ['rule_code' => 'RULE'], [$first], 2100, new DateTimeImmutable('2026-12-03T10:00:00+00:00'),
    ),
    InvalidArgumentException::class,
);

Assert::exception(
    static fn () => new TaxOrderSnapshot(
        1, 'CZ', 'CZK', ['nested' => ['taxId' => 'CZ12345678']],
        ['rule_code' => 'RULE'], [$first], 2100, new DateTimeImmutable('2026-12-03T10:00:00+00:00'),
    ),
    InvalidArgumentException::class,
);

Assert::exception(
    static fn () => new TaxOrderSnapshot(
        1, 'CZ', 'CZK', ['sellerVatNumber' => 'CZ12345678'],
        ['rule_code' => 'RULE'], [$first], 2100, new DateTimeImmutable('2026-12-03T10:00:00+00:00'),
    ),
    InvalidArgumentException::class,
);

Assert::exception(
    static fn () => new TaxOrderSnapshot(
        1, 'CZ', 'CZK', ['amount' => 12.5],
        ['rule_code' => 'RULE'], [$first], 2100, new DateTimeImmutable('2026-12-03T10:00:00+00:00'),
    ),
    InvalidArgumentException::class,
);

echo "OK\n";
?>
--EXPECT--
OK
