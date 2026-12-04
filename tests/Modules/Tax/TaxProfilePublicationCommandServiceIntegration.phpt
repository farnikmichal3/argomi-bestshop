--TEST--
Tax profile publication is atomic, requires an active administrator and rechecks validation
--FILE--
<?php

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Tax\Domain\TaxProfilePublicationConflict;
use App\Modules\Tax\Infrastructure\Persistence\TaxProfilePublicationCommandService;
use App\Modules\Tax\Infrastructure\Persistence\TaxProfilePublicationValidationService;
use App\Shared\Infrastructure\Transaction\NetteTransaction;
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
$adminRoleId = (int) $pdo->query("SELECT id FROM admin_role WHERE code = 'admin'")->fetchColumn();
Assert::true($marketId > 0);
Assert::true($adminRoleId > 0);

$marketContext = new MarketContext($marketId, 'CZ', 'CZ', 'cs', new Currency('CZK', 2));
$validator = new TaxProfilePublicationValidationService($database);
$service = new TaxProfilePublicationCommandService($database, new NetteTransaction($database), $validator);
$suffix = strtoupper(bin2hex(random_bytes(6)));
$profileCode = 'PUBLISH-' . $suffix;
$scenarioCode = 'PUBLISH_TEST_' . $suffix;

$pdo->beginTransaction();

try {
    $pdo->prepare(
        'INSERT INTO admin_user (email, password_hash, status) VALUES (?, ?, ?)',
    )->execute(['tax-publish-admin-' . $suffix . '@example.invalid', 'test-placeholder-not-for-login', 'active']);
    $adminId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        'INSERT INTO admin_user (email, password_hash, status) VALUES (?, ?, ?)',
    )->execute(['tax-publish-unprivileged-' . $suffix . '@example.invalid', 'test-placeholder-not-for-login', 'active']);
    $unprivilegedAdminId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        'INSERT INTO admin_user_role (admin_user_id, admin_role_id) VALUES (?, ?)',
    )->execute([$adminId, $adminRoleId]);

    $pdo->prepare(
        'INSERT INTO tax_profile (sales_market_id, code, scenario_code, name) VALUES (?, ?, ?, ?)',
    )->execute([$marketId, $profileCode, $scenarioCode, 'Publication test']);

    $profileId = (int) $pdo->lastInsertId();
    $insertVersion = $pdo->prepare(
        "INSERT INTO tax_profile_version
            (tax_profile_id, version_no, status, effective_from, is_enabled, change_reason)
         VALUES (?, ?, 'DRAFT', ?, ?, ?)",
    );
    $insertVersion->execute([$profileId, 1, '2027-01-01', 1, 'Enabled test draft']);
    $insertVersion->execute([$profileId, 2, '2027-02-01', 0, 'Disabled test draft']);

    Assert::exception(
        fn () => $service->publishDraft($marketContext, $profileCode, 2, $unprivilegedAdminId),
        TaxProfilePublicationConflict::class,
    );
    Assert::same(
        'DRAFT',
        $database->table('tax_profile_version')->where('tax_profile_id', $profileId)->where('version_no', 2)->fetch()->status,
    );

    $blocked = Assert::exception(
        fn () => $service->publishDraft($marketContext, $profileCode, 1, $adminId),
        TaxProfilePublicationConflict::class,
    );
    Assert::same(['SCENARIO_RULES_NOT_CONFIGURED'], $blocked->blockingIssues);
    Assert::same(
        'DRAFT',
        $database->table('tax_profile_version')->where('tax_profile_id', $profileId)->where('version_no', 1)->fetch()->status,
    );

    $published = $service->publishDraft($marketContext, $profileCode, 2, $adminId);
    Assert::same($profileCode, $published->profileCode);
    Assert::same(2, $published->versionNo);
    Assert::same('2027-02-01', $published->effectiveFrom->format('Y-m-d'));
    Assert::false($published->isEnabled);

    $stored = $database->table('tax_profile_version')
        ->where('tax_profile_id', $profileId)
        ->where('version_no', 2)
        ->fetch();
    Assert::same('PUBLISHED', $stored->status);
    Assert::same($adminId, (int) $stored->admin_user_id);
    Assert::true($stored->published_at !== null);
    Assert::same('2027-02-01', $stored->published_effective_from->format('Y-m-d'));

    $auditEvent = $database->table('tax_profile_audit_event')
        ->where('tax_profile_id', $profileId)
        ->where('event_type', 'PUBLISHED')
        ->fetch();
    Assert::true($auditEvent !== null);
    Assert::same('ADMIN', $auditEvent->actor_type);
    Assert::same($adminId, (int) $auditEvent->admin_user_id);
    Assert::same($profileId, (int) $auditEvent->tax_profile_id);
    $auditPayload = json_decode((string) $auditEvent->event_payload, true, 512, JSON_THROW_ON_ERROR);
    Assert::same($profileCode, $auditPayload['profileCode']);
    Assert::same(2, $auditPayload['versionNo']);
    Assert::same('2027-02-01', $auditPayload['effectiveFrom']);
    Assert::false(array_key_exists('taxIdentifier', $auditPayload));
    Assert::false(array_key_exists('ciphertext', $auditPayload));

    Assert::exception(
        fn () => $pdo->exec('UPDATE tax_profile_audit_event SET event_type = \'DRAFT_UPDATED\' WHERE id = ' . (int) $auditEvent->id),
        PDOException::class,
    );
    Assert::exception(
        fn () => $pdo->exec('DELETE FROM tax_profile_audit_event WHERE id = ' . (int) $auditEvent->id),
        PDOException::class,
    );

    Assert::exception(
        fn () => $service->publishDraft($marketContext, $profileCode, 2, $adminId),
        TaxProfilePublicationConflict::class,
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
