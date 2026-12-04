--TEST--
Tax profile version reader resolves effective versions and database rejects duplicate market scenarios
--FILE--
<?php

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Tax\Api\Dto\TaxProfileVersion;
use App\Modules\Tax\Infrastructure\Persistence\TaxProfileVersionQueryService;
use App\Shared\Domain\Money\Currency;
use Nette\Database\Explorer;
use Tests\Support\IntegrationTestBootstrap;
use Tester\Assert;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);

/** @var Explorer $database */
$database = $integration->database;
$pdo = $database->getConnection()->getPdo();
$marketId = (int) $pdo->query("SELECT id FROM sales_market WHERE code = 'CZ'")->fetchColumn();
Assert::true($marketId > 0);

$context = new MarketContext($marketId, 'CZ', 'CZ', 'cs', new Currency('CZK', 2));
$suffix = strtoupper(bin2hex(random_bytes(6)));
$scenarioCode = 'TEST_SCENARIO_' . $suffix;
$pdo->beginTransaction();

try {
    $pdo->prepare(
        'INSERT INTO admin_user (email, password_hash, status) VALUES (?, ?, \'active\')',
    )->execute(['tax-profile-test-' . $suffix . '@example.invalid', 'test-placeholder-not-for-login']);
    $adminId = (int) $pdo->lastInsertId();
    Assert::true($adminId > 0);

    $pdo->prepare(
        'INSERT INTO tax_profile (sales_market_id, code, scenario_code, name) VALUES (?, ?, ?, ?)',
    )->execute([$marketId, 'EFFECTIVE-' . $suffix, $scenarioCode, 'Effective profile test']);
    $profileId = (int) $pdo->lastInsertId();

    $insertVersion = $pdo->prepare(
        'INSERT INTO tax_profile_version (
            tax_profile_id, version_no, status, effective_from, is_enabled,
            change_reason, published_at, admin_user_id
         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
    );

    $insertVersion->execute([
        $profileId, 1, 'PUBLISHED', '2026-01-01', 1,
        'Initial effective version', '2026-01-01 08:00:00', $adminId,
    ]);
    $insertVersion->execute([
        $profileId, 2, 'PUBLISHED', '2026-12-01', 1,
        'Next enabled version', '2026-11-20 08:00:00', $adminId,
    ]);
    $insertVersion->execute([
        $profileId, 3, 'DRAFT', '2027-01-01', 1,
        'Unpublished future draft', null, null,
    ]);
    $insertVersion->execute([
        $profileId, 4, 'PUBLISHED', '2027-02-01', 0,
        'Disable profile', '2027-01-20 08:00:00', $adminId,
    ]);

    $reader = new TaxProfileVersionQueryService($database);
    $effective = $reader->findEffective($context, $scenarioCode, new DateTimeImmutable('2026-06-15'));

    Assert::type(TaxProfileVersion::class, $effective);
    Assert::same('EFFECTIVE-' . $suffix, $effective->profileCode);
    Assert::same($scenarioCode, $effective->scenarioCode);
    Assert::same(1, $effective->versionNo);
    Assert::same('2026-01-01', $effective->effectiveFrom->format('Y-m-d'));
    Assert::same('2026-11-30', $effective->effectiveTo?->format('Y-m-d'));

    Assert::same(null, $reader->findEffective($context, $scenarioCode, new DateTimeImmutable('2025-12-31')));
    Assert::same(2, $reader->findEffective($context, $scenarioCode, new DateTimeImmutable('2026-12-01'))?->versionNo);
    Assert::same(2, $reader->findEffective($context, $scenarioCode, new DateTimeImmutable('2027-01-15'))?->versionNo);
    // A published disabled version closes the previous version and must not fall back.
    Assert::same(null, $reader->findEffective($context, $scenarioCode, new DateTimeImmutable('2027-02-01')));

    Assert::same(
        null,
        $reader->findEffective($context, 'UNCONFIGURED_SCENARIO', new DateTimeImmutable('2026-06-15')),
    );

    $duplicateProfile = $pdo->prepare(
        'INSERT INTO tax_profile (sales_market_id, code, scenario_code, name) VALUES (?, ?, ?, ?)',
    );
    Assert::exception(
        static fn() => $duplicateProfile->execute([
            $marketId,
            'DUPLICATE-' . $suffix,
            $scenarioCode,
            'Duplicate scenario profile',
        ]),
        PDOException::class,
    );
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo "OK\n";
?>
--EXPECT--
OK
