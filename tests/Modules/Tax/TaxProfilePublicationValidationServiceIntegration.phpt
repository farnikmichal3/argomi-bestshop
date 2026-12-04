--TEST--
Tax profile publication validation fails closed on incomplete scenario rules and unsafe registrations
--FILE--
<?php

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Tax\Api\TaxRegistrationUsage;
use App\Modules\Tax\Infrastructure\Persistence\TaxProfilePublicationValidationService;
use App\Modules\Tax\Infrastructure\Persistence\TaxProfileRegistrationCommandService;
use App\Shared\Infrastructure\Transaction\NetteTransaction;
use App\Shared\Domain\Money\Currency;
use Tests\Support\IntegrationTestBootstrap;
use Tester\Assert;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);

/** @var Nette\Database\Explorer $database */
$database = $integration->database;
$pdo = $database->getConnection()->getPdo();
$marketId = (int) $pdo->query("SELECT id FROM sales_market WHERE code = 'CZ'")->fetchColumn();
Assert::true($marketId > 0);
$marketContext = new MarketContext($marketId, 'CZ', 'CZ', 'cs', new Currency('CZK', 2));
$service = new TaxProfilePublicationValidationService($database);

$suffix = strtoupper(bin2hex(random_bytes(6)));
$profileCode = 'VALIDATE-' . $suffix;
$registrationPublicId = '01J' . substr($suffix . str_repeat('A', 23), 0, 23);
$pdo->beginTransaction();

try {
    $pdo->prepare("INSERT INTO admin_user (email, password_hash, status) VALUES (?, ?, 'active')")
        ->execute(['tax-validation-assignment-' . $suffix . '@example.invalid', 'test-placeholder-not-for-login']);
    $adminId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        'INSERT INTO tax_profile (sales_market_id, code, scenario_code, name) VALUES (?, ?, ?, ?)',
    )->execute([$marketId, $profileCode, 'VALIDATION_TEST_' . $suffix, 'Validation test']);
    $profileId = (int) $pdo->lastInsertId();

    $insertVersion = $pdo->prepare(
        "INSERT INTO tax_profile_version
            (tax_profile_id, version_no, status, effective_from, is_enabled, change_reason)
         VALUES (?, ?, 'DRAFT', '2027-01-01', ?, ?)",
    );
    $insertVersion->execute([$profileId, 1, 1, 'Enabled test draft']);
    $insertVersion->execute([$profileId, 2, 0, 'Disabled test draft']);

    $enabled = $service->validateDraft($marketContext, $profileCode, 1);
    Assert::false($enabled->canPublish());
    Assert::same(['SCENARIO_RULES_NOT_CONFIGURED'], $enabled->blockingIssues);

    $disabled = $service->validateDraft($marketContext, $profileCode, 2);
    Assert::true($disabled->canPublish());
    Assert::same([], $disabled->blockingIssues);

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

    $assignmentService = new TaxProfileRegistrationCommandService($database, new NetteTransaction($database));
    $assignmentService->assign(
        $marketContext,
        $profileCode,
        2,
        $registrationPublicId,
        TaxRegistrationUsage::SellerVat,
        $adminId,
    );

    $withPending = $service->validateDraft($marketContext, $profileCode, 2);
    Assert::false($withPending->canPublish());
    Assert::same(['REGISTRATION_NOT_VERIFIED'], $withPending->blockingIssues);

    Assert::same(
        ['PROFILE_NOT_FOUND'],
        $service->validateDraft($marketContext, 'MISSING-' . $suffix, 1)->blockingIssues,
    );
    Assert::same(
        ['VERSION_NOT_FOUND'],
        $service->validateDraft($marketContext, $profileCode, 99)->blockingIssues,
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
