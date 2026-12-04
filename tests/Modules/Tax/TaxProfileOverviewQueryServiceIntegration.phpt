--TEST--
Tax profile overview reader returns only the selected market with safe profile and version metadata
--FILE--
<?php

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Tax\Api\Dto\TaxProfileOverview;
use App\Modules\Tax\Infrastructure\Persistence\TaxProfileOverviewQueryService;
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

$pdo->beginTransaction();

$countProfiles = $pdo->prepare(
    'SELECT COUNT(*) FROM tax_profile WHERE sales_market_id = ?',
);
$countProfiles->execute([$marketId]);
$profilesBefore = (int) $countProfiles->fetchColumn();

$suffix = strtoupper(bin2hex(random_bytes(6)));

try {
    $pdo->prepare(
        'INSERT INTO admin_user (email, password_hash, status) VALUES (?, ?, \'active\')',
    )->execute(['tax-overview-' . $suffix . '@example.invalid', 'test-placeholder-not-for-login']);
    $adminId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        'INSERT INTO tax_profile (sales_market_id, code, scenario_code, name) VALUES (?, ?, ?, ?)',
    )->execute([$marketId, 'OVERVIEW-' . $suffix, 'DOMESTIC_B2C_GOODS', 'Overview test profile']);
    $profileId = (int) $pdo->lastInsertId();

    $insertVersion = $pdo->prepare(
        'INSERT INTO tax_profile_version (
            tax_profile_id, version_no, status, effective_from, is_enabled,
            change_reason, published_at, admin_user_id
         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
    );
    $insertVersion->execute([
        $profileId, 1, 'PUBLISHED', '2026-01-01', 1,
        'Published version', '2026-01-01 08:00:00', $adminId,
    ]);
    $insertVersion->execute([
        $profileId, 2, 'DRAFT', null, 1,
        'Draft version', null, null,
    ]);

    $reader = new TaxProfileOverviewQueryService($database);
    $overviews = $reader->findForMarket(
        new MarketContext($marketId, 'CZ', 'CZ', 'cs', new Currency('CZK', 2)),
    );

    Assert::count($profilesBefore + 1, $overviews);
    $matches = array_values(array_filter(
        $overviews,
        static fn (TaxProfileOverview $overview): bool => $overview->profileCode === 'OVERVIEW-' . $suffix,
    ));
    Assert::count(1, $matches);
    $overview = $matches[0];
    Assert::type(TaxProfileOverview::class, $overview);
    Assert::same('DOMESTIC_B2C_GOODS', $overview->scenarioCode);
    Assert::same('Overview test profile', $overview->name);
    Assert::count(2, $overview->versions);
    Assert::same(2, $overview->versions[0]->versionNo);
    Assert::same('DRAFT', $overview->versions[0]->status);
    Assert::same(null, $overview->versions[0]->publishedAt);
    Assert::same(1, $overview->versions[1]->versionNo);
    Assert::same('PUBLISHED', $overview->versions[1]->status);
    Assert::same('2026-01-01', $overview->versions[1]->effectiveFrom?->format('Y-m-d'));
    Assert::same('2026-01-01 08:00:00', $overview->versions[1]->publishedAt?->format('Y-m-d H:i:s'));
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo "OK\n";
?>
--EXPECT--
OK
