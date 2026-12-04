--TEST--
Tax profile registration assignment is transactional, market-scoped and draft-only
--FILE--
<?php

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Tax\Api\TaxRegistrationUsage;
use App\Modules\Tax\Domain\TaxProfileRegistrationAssignmentConflict;
use App\Modules\Tax\Infrastructure\Persistence\TaxProfileRegistrationCommandService;
use App\Modules\Tax\Infrastructure\Persistence\TaxProfileRegistrationQueryService;
use App\Shared\Application\Transaction\Transaction;
use App\Shared\Domain\Money\Currency;
use App\Shared\Infrastructure\Transaction\NetteTransaction;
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
$marketContext = new MarketContext($marketId, 'CZ', 'CZ', 'cs', new Currency('CZK', 2));
$service = new TaxProfileRegistrationCommandService($database, new NetteTransaction($database));
$reader = new TaxProfileRegistrationQueryService($database);

$suffix = strtoupper(bin2hex(random_bytes(6)));
$profileCode = 'ASSIGN-' . $suffix;
$registrationPublicId = '01J' . substr($suffix . str_repeat('A', 23), 0, 23);
$pdo->beginTransaction();

try {
    $pdo->prepare("INSERT INTO admin_user (email, password_hash, status) VALUES (?, ?, 'active')")
        ->execute(['tax-registration-assignment-' . $suffix . '@example.invalid', 'test-placeholder-not-for-login']);
    $adminId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        'INSERT INTO tax_profile (sales_market_id, code, scenario_code, name) VALUES (?, ?, ?, ?)',
    )->execute([$marketId, $profileCode, 'DOMESTIC_B2C_GOODS', 'Assignment test']);
    $profileId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        "INSERT INTO tax_profile_version (tax_profile_id, version_no, status, change_reason)
         VALUES (?, 1, 'DRAFT', 'Assignment test')",
    )->execute([$profileId]);

    $pdo->prepare(
        'INSERT INTO tax_registration (
            public_id, scheme_code, issuing_country_code,
            identifier_ciphertext, identifier_nonce, encryption_key_version,
            identifier_blind_index, blind_index_key_version,
            valid_from, verification_status
         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
    )->execute([
        $registrationPublicId,
        'VAT',
        'CZ',
        str_repeat('C', 17),
        random_bytes(24),
        'enc-v1',
        random_bytes(32),
        'index-v1',
        '2026-01-01',
        'PENDING',
    ]);

    $service->assign($marketContext, $profileCode, 1, $registrationPublicId, TaxRegistrationUsage::SellerVat, $adminId);
    $assigned = $reader->findForProfileVersion($marketContext, $profileCode, 1);
    Assert::count(1, $assigned);
    Assert::same($registrationPublicId, $assigned[0]->registrationPublicId);
    Assert::same(TaxRegistrationUsage::SellerVat, $assigned[0]->usage);
    Assert::same('PENDING', $assigned[0]->verificationStatus->value);
    Assert::false(property_exists($assigned[0], 'identifier'));
    Assert::false(property_exists($assigned[0], 'ciphertext'));
    Assert::false(property_exists($assigned[0], 'blindIndex'));

    $assignedAudit = $database->table('tax_profile_audit_event')
        ->where('tax_profile_id', $profileId)
        ->where('event_type', 'REGISTRATION_ASSIGNED')
        ->fetch();
    Assert::true($assignedAudit !== null);
    Assert::same('ADMIN', $assignedAudit->actor_type);
    Assert::same($adminId, (int) $assignedAudit->admin_user_id);
    Assert::same($profileCode, $database->table('tax_profile')->where('code', $profileCode)->fetch()->code);
    $assignedPayload = json_decode((string) $assignedAudit->event_payload, true, 512, JSON_THROW_ON_ERROR);
    Assert::same('SELLER_VAT', $assignedPayload['usageCode']);
    Assert::same($registrationPublicId, $assignedPayload['registrationPublicId']);
    Assert::false(array_key_exists('ciphertext', $assignedPayload));
    Assert::false(array_key_exists('identifier', $assignedPayload));

    Assert::exception(
        static fn () => $service->assign($marketContext, $profileCode, 1, $registrationPublicId, TaxRegistrationUsage::SellerVat, $adminId),
        TaxProfileRegistrationAssignmentConflict::class,
    );

    $service->unassign($marketContext, $profileCode, 1, $registrationPublicId, TaxRegistrationUsage::SellerVat, $adminId);
    Assert::same([], $reader->findForProfileVersion($marketContext, $profileCode, 1));
    Assert::same(2, $database->table('tax_profile_audit_event')
        ->where('tax_profile_id', $profileId)
        ->where('event_type', ['REGISTRATION_ASSIGNED', 'REGISTRATION_UNASSIGNED'])
        ->count('*'));

    Assert::exception(
        static fn () => $service->unassign($marketContext, $profileCode, 1, $registrationPublicId, TaxRegistrationUsage::SellerVat, $adminId),
        TaxProfileRegistrationAssignmentConflict::class,
    );

    Assert::exception(
        static fn () => $service->assign($marketContext, $profileCode, 2, $registrationPublicId, TaxRegistrationUsage::SellerVat, $adminId),
        TaxProfileRegistrationAssignmentConflict::class,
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
