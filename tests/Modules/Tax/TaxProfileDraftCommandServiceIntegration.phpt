--TEST--
Tax profile draft commands create and update only drafts for the explicit market
--FILE--
<?php

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Tax\Domain\TaxProfileDraftConflict;
use App\Modules\Tax\Infrastructure\Persistence\TaxProfileDraftCommandService;
use App\Shared\Application\Transaction\Transaction;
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

$suffix = strtoupper(bin2hex(random_bytes(6)));
$market = new MarketContext($marketId, 'CZ', 'CZ', 'cs', new Currency('CZK', 2));
$transaction = new class implements Transaction {
    public function run(callable $operation): mixed
    {
        return $operation();
    }
};
$writer = new TaxProfileDraftCommandService($database, $transaction);
$pdo->beginTransaction();

try {
    $pdo->prepare("INSERT INTO admin_user (email, password_hash, status) VALUES (?, ?, 'active')")
        ->execute(['tax-draft-editor-' . $suffix . '@example.invalid', 'test-placeholder-not-for-login']);
    $adminId = (int) $pdo->lastInsertId();

    $draft = $writer->createDraftProfile(
        $market,
        'DRAFT-' . $suffix,
        'DRAFT_SCENARIO_' . $suffix,
        'Draft test profile',
        new DateTimeImmutable('2027-01-01'),
        'Initial draft',
        $adminId,
    );

    Assert::same(1, $draft->versionNo);
    Assert::same('DRAFT-' . $suffix, $draft->profileCode);
    Assert::same('DRAFT_SCENARIO_' . $suffix, $draft->scenarioCode);
    Assert::same('2027-01-01', $draft->effectiveFrom->format('Y-m-d'));
    Assert::same('Initial draft', $draft->changeReason);

    $next = $writer->createDraftVersion(
        $market,
        'DRAFT-' . $suffix,
        new DateTimeImmutable('2027-02-01'),
        'Second draft',
        $adminId,
        false,
    );
    Assert::same(2, $next->versionNo);
    Assert::false($next->isEnabled);

    $updated = $writer->updateDraftVersion(
        $market,
        'DRAFT-' . $suffix,
        2,
        new DateTimeImmutable('2027-03-01'),
        'Corrected effective date',
        $adminId,
        true,
    );
    Assert::same('2027-03-01', $updated->effectiveFrom->format('Y-m-d'));
    Assert::same('Corrected effective date', $updated->changeReason);
    Assert::true($updated->isEnabled);

    $stored = $database->table('tax_profile_version')
        ->where('version_no', 2)
        ->where('tax_profile_id', $database->table('tax_profile')->where('code', 'DRAFT-' . $suffix)->fetch()->id)
        ->fetch();
    Assert::same('DRAFT', $stored->status);
    Assert::same('2027-03-01', $stored->effective_from->format('Y-m-d'));

    $profileIdForAudit = (int) $database->table('tax_profile')->where('code', 'DRAFT-' . $suffix)->fetch()->id;
    $auditQuery = $pdo->prepare(
        'SELECT event_type, actor_type
         FROM tax_profile_audit_event
         WHERE tax_profile_id = ?
         ORDER BY id',
    );
    $auditQuery->execute([$profileIdForAudit]);
    $draftAuditEvents = $auditQuery->fetchAll(PDO::FETCH_ASSOC);
    Assert::count(3, $draftAuditEvents);
    Assert::same('DRAFT_CREATED', $draftAuditEvents[0]['event_type']);
    Assert::same('DRAFT_CREATED', $draftAuditEvents[1]['event_type']);
    Assert::same('DRAFT_UPDATED', $draftAuditEvents[2]['event_type']);
    Assert::same('ADMIN', $draftAuditEvents[2]['actor_type']);
    $auditAdminQuery = $pdo->prepare('SELECT admin_user_id FROM tax_profile_audit_event WHERE tax_profile_id = ? ORDER BY id LIMIT 1');
    $auditAdminQuery->execute([$profileIdForAudit]);
    Assert::same((string) $adminId, (string) $auditAdminQuery->fetchColumn());

    Assert::exception(
        fn () => $writer->createDraftProfile(
            $market,
            'DRAFT-' . $suffix,
            'ANOTHER_SCENARIO_' . $suffix,
            'Duplicate profile',
            new DateTimeImmutable('2027-01-01'),
            'Duplicate code',
            $adminId,
        ),
        TaxProfileDraftConflict::class,
    );

    Assert::exception(
        fn () => $writer->createDraftProfile(
            $market,
            'OTHER-' . $suffix,
            'DRAFT_SCENARIO_' . $suffix,
            'Duplicate scenario',
            new DateTimeImmutable('2027-01-01'),
            'Duplicate scenario',
            $adminId,
        ),
        TaxProfileDraftConflict::class,
    );

    $profileId = (int) $database->table('tax_profile')->where('code', 'DRAFT-' . $suffix)->fetch()->id;
    $pdo->prepare(
        "UPDATE tax_profile_version
         SET status = 'PUBLISHED', effective_from = ?, published_at = ?, admin_user_id = ?, is_enabled = 0
         WHERE tax_profile_id = ? AND version_no = 1",
    )->execute(['2027-01-01', '2026-12-04 08:00:00', $adminId, $profileId]);

    Assert::exception(
        fn () => $writer->updateDraftVersion(
            $market,
            'DRAFT-' . $suffix,
            1,
            new DateTimeImmutable('2027-04-01'),
            'Must not change published version',
            $adminId,
            true,
        ),
        TaxProfileDraftConflict::class,
    );

    Assert::exception(
        fn () => $writer->updateDraftVersion(
            $market,
            'DRAFT-' . $suffix,
            99,
            new DateTimeImmutable('2027-04-01'),
            'Missing version',
            $adminId,
            true,
        ),
        TaxProfileDraftConflict::class,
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
