--TEST--
Tax profile publication validation fails closed on incomplete scenario rules and unsafe registrations
--FILE--
<?php

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Tax\Api\Dto\TaxProfilePublicationValidation;
use App\Modules\Tax\Infrastructure\Persistence\TaxProfilePublicationValidationService;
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
    fwrite(STDERR, "MARK profile before\n");
    $pdo->prepare(
        'INSERT INTO tax_profile (sales_market_id, code, scenario_code, name) VALUES (?, ?, ?, ?)',
    )->execute([$marketId, $profileCode, 'VALIDATION_TEST_' . $suffix, 'Validation test']);
    fwrite(STDERR, "MARK profile after\n");
    $profileId = (int) $pdo->lastInsertId();

    $insertVersion = $pdo->prepare(
        "INSERT INTO tax_profile_version
            (tax_profile_id, version_no, status, effective_from, is_enabled, change_reason)
         VALUES (?, ?, 'DRAFT', '2027-01-01', ?, ?)",
    );
    fwrite(STDERR, "MARK version1 before\n");
    $insertVersion->execute([$profileId, 1, 1, 'Enabled test draft']);
    fwrite(STDERR, "MARK version1 after\n");
    fwrite(STDERR, "MARK version2 before\n");
    $insertVersion->execute([$profileId, 2, 0, 'Disabled test draft']);
    fwrite(STDERR, "MARK version2 after\n");

    fwrite(STDERR, "MARK validate before\n");
    $enabled = $service->validateDraft($marketContext, $profileCode, 1);
    fwrite(STDERR, "MARK validate after\n");
    Assert::false($enabled->canPublish());
    Assert::same(['SCENARIO_RULES_NOT_CONFIGURED'], $enabled->blockingIssues);

    $disabled = $service->validateDraft($marketContext, $profileCode, 2);
    Assert::true($disabled->canPublish());
    Assert::same([], $disabled->blockingIssues);

    fwrite(STDERR, "MARK registration before\n");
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
    fwrite(STDERR, "MARK registration after\n");
    $registrationId = (int) $pdo->lastInsertId();

    fwrite(STDERR, "MARK assignment before\n");
    $pdo->prepare(
        'INSERT INTO tax_profile_version_registration
            (tax_profile_version_id, tax_registration_id, usage_code)
         VALUES ((SELECT id FROM tax_profile_version WHERE tax_profile_id = ? AND version_no = 2), ?, ?)',
    )->execute([$profileId, $registrationId, 'SELLER_VAT']);

    fwrite(STDERR, "MARK assignment after\n");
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
