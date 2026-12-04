--TEST--
Tax scenario rule catalog is typed, effective-dated, immutable and enforces registration requirements
--FILE--
<?php

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Tax\Api\TaxRegistrationUsage;
use App\Modules\Tax\Infrastructure\Persistence\TaxProfilePublicationCommandService;
use App\Modules\Tax\Infrastructure\Persistence\TaxProfilePublicationValidationService;
use App\Modules\Tax\Infrastructure\Persistence\TaxProfileRegistrationCommandService;
use App\Shared\Domain\Money\Currency;
use App\Shared\Infrastructure\Transaction\NetteTransaction;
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
$validator = new TaxProfilePublicationValidationService($database);

$suffix = strtoupper(bin2hex(random_bytes(6)));
$profileCode = 'SCENARIO-' . $suffix;
$scenarioCode = 'SCENARIO_TEST_' . $suffix;
$adminEmail = 'tax-scenario-' . $suffix . '@example.invalid';
$pdo->beginTransaction();

try {
    $pdo->prepare("INSERT INTO admin_user (email, password_hash, status) VALUES (?, ?, 'active')")
        ->execute([$adminEmail, 'test-placeholder-not-for-login']);
    $adminId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        'INSERT INTO tax_profile (sales_market_id, code, scenario_code, name) VALUES (?, ?, ?, ?)',
    )->execute([$marketId, $profileCode, $scenarioCode, 'Scenario catalog test']);
    $profileId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        "INSERT INTO tax_profile_version
            (tax_profile_id, version_no, status, effective_from, is_enabled, change_reason)
         VALUES (?, 1, 'DRAFT', '2027-01-01', 1, 'Scenario catalog test')",
    )->execute([$profileId]);
    $versionId = (int) $pdo->lastInsertId();

    Assert::same(
        ['SCENARIO_RULES_NOT_CONFIGURED'],
        $validator->validateDraft($marketContext, $profileCode, 1)->blockingIssues,
    );

    $pdo->prepare(
        "INSERT INTO tax_jurisdiction_catalog (code, jurisdiction_kind, country_code)
         VALUES ('CZ', 'COUNTRY', 'CZ')",
    )->execute();
    $jurisdictionId = (int) $pdo->lastInsertId();
    $pdo->prepare(
        "INSERT INTO tax_regime_catalog (code, regime_kind)
         VALUES ('CZ_DOMESTIC_STANDARD', 'DOMESTIC_STANDARD')",
    )->execute();
    $regimeId = (int) $pdo->lastInsertId();
    $pdo->prepare(
        "INSERT INTO tax_scenario_rule_set
            (scenario_code, version_no, supply_kind, customer_status, support_status, registration_policy, effective_from)
         VALUES (?, 1, 'GOODS', 'B2C', 'CONFIGURABLE', 'REQUIRED', '2027-01-01')",
    )->execute([$scenarioCode]);
    $ruleSetId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        "INSERT INTO tax_scenario_rule_set_jurisdiction
            (tax_scenario_rule_set_id, tax_jurisdiction_catalog_id, jurisdiction_role, is_required)
         VALUES (?, ?, 'TAXING', 1)",
    )->execute([$ruleSetId, $jurisdictionId]);
    $pdo->prepare(
        "INSERT INTO tax_scenario_rule_set_regime (tax_scenario_rule_set_id, tax_regime_catalog_id)
         VALUES (?, ?)",
    )->execute([$ruleSetId, $regimeId]);
    $pdo->prepare(
        "INSERT INTO tax_scenario_rule_set_registration_requirement
            (tax_scenario_rule_set_id, usage_code, requirement_status, issuing_country_code)
         VALUES (?, 'SELLER_VAT', 'REQUIRED', 'CZ')",
    )->execute([$ruleSetId]);

    $missing = $validator->validateDraft($marketContext, $profileCode, 1);
    Assert::same(['REQUIRED_REGISTRATION_MISSING'], $missing->blockingIssues);

    $registrationService = new TaxProfileRegistrationCommandService(
        $database,
        new NetteTransaction($database),
    );

    $insertRegistration = $pdo->prepare(
        'INSERT INTO tax_registration (
            public_id, scheme_code, issuing_country_code,
            identifier_ciphertext, identifier_nonce, encryption_key_version,
            identifier_blind_index, blind_index_key_version,
            valid_from, verification_status, verified_at
         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
    );

    $wrongPublicId = '01J' . substr($suffix . str_repeat('A', 23), 0, 23);
    $insertRegistration->execute([
        $wrongPublicId,
        'VAT',
        'DE',
        str_repeat('C', 17),
        random_bytes(24),
        'enc-v1',
        random_bytes(32),
        'index-v1',
        '2026-01-01',
        'VERIFIED',
        '2026-01-01 00:00:00',
    ]);
    $registrationService->assign(
        $marketContext,
        $profileCode,
        1,
        $wrongPublicId,
        TaxRegistrationUsage::SellerVat,
        $adminId,
    );

    Assert::same(
        ['REGISTRATION_ISSUING_COUNTRY_MISMATCH'],
        $validator->validateDraft($marketContext, $profileCode, 1)->blockingIssues,
    );

    $registrationService->unassign(
        $marketContext,
        $profileCode,
        1,
        $wrongPublicId,
        TaxRegistrationUsage::SellerVat,
        $adminId,
    );

    $validPublicId = '01K' . substr($suffix . str_repeat('B', 23), 0, 23);
    $insertRegistration->execute([
        $validPublicId,
        'VAT',
        'CZ',
        str_repeat('D', 17),
        random_bytes(24),
        'enc-v1',
        random_bytes(32),
        'index-v1',
        '2026-01-01',
        'VERIFIED',
        '2026-01-01 00:00:00',
    ]);
    $registrationService->assign(
        $marketContext,
        $profileCode,
        1,
        $validPublicId,
        TaxRegistrationUsage::SellerVat,
        $adminId,
    );

    $valid = $validator->validateDraft($marketContext, $profileCode, 1);
    Assert::true($valid->canPublish());
    Assert::same([], $valid->blockingIssues);
    Assert::same(1, $valid->scenarioRuleSetVersionNo);

    $adminRoleId = (int) $pdo->query("SELECT id FROM admin_role WHERE code = 'admin'")->fetchColumn();
    Assert::true($adminRoleId > 0);
    $pdo->prepare(
        'INSERT INTO admin_user_role (admin_user_id, admin_role_id) VALUES (?, ?)',
    )->execute([$adminId, $adminRoleId]);

    $publisher = new TaxProfilePublicationCommandService(
        $database,
        new NetteTransaction($database),
        $validator,
    );
    $publication = $publisher->publishDraft($marketContext, $profileCode, 1, $adminId);
    Assert::same($profileCode, $publication->profileCode);
    Assert::same(1, $publication->versionNo);

    $publishedVersion = $pdo->prepare(
        'SELECT status, tax_scenario_rule_set_id FROM tax_profile_version WHERE id = ?',
    );
    $publishedVersion->execute([$versionId]);
    $publishedRow = $publishedVersion->fetch(PDO::FETCH_ASSOC);
    Assert::same('PUBLISHED', $publishedRow['status']);
    Assert::same($ruleSetId, (int) $publishedRow['tax_scenario_rule_set_id']);

    Assert::exception(
        static fn () => $pdo->prepare(
            'UPDATE tax_scenario_rule_set SET support_status = ? WHERE id = ?',
        )->execute(['MANUAL_REVIEW', $ruleSetId]),
        PDOException::class,
    );

    Assert::same(1, (int) $pdo->query(
        'SELECT COUNT(*) FROM tax_scenario_rule_set WHERE id = ' . $ruleSetId,
    )->fetchColumn());
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo "OK\n";
?>
--EXPECT--
OK
