--TEST--
Tax profile registration reader exposes only safe metadata and typed assignment status
--FILE--
<?php

use App\Modules\Tax\Api\Dto\TaxProfileRegistration;
use App\Modules\Market\Api\Dto\MarketContext;
use App\Shared\Domain\Money\Currency;
use App\Modules\Tax\Api\TaxRegistrationUsage;
use App\Modules\Tax\Api\TaxRegistrationVerificationStatus;
use App\Modules\Tax\Infrastructure\Persistence\TaxProfileRegistrationQueryService;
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

$suffix = strtoupper(bin2hex(random_bytes(6)));
$pdo->beginTransaction();

try {
    $pdo->prepare(
        'INSERT INTO tax_profile (sales_market_id, code, scenario_code, name) VALUES (?, ?, ?, ?)',
    )->execute([$marketId, 'READER-' . $suffix, 'DOMESTIC_B2C_GOODS', 'Reader test']);
    $profileId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        "INSERT INTO tax_profile_version (tax_profile_id, version_no, status, change_reason)
         VALUES (?, 1, 'DRAFT', 'Registration reader test')",
    )->execute([$profileId]);
    $versionId = (int) $pdo->lastInsertId();

    $insertRegistration = $pdo->prepare(
        'INSERT INTO tax_registration (
            public_id, scheme_code, issuing_country_code,
            identifier_ciphertext, identifier_nonce, encryption_key_version,
            identifier_blind_index, blind_index_key_version,
            valid_from, valid_to, verification_status, verified_at
         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
    );

    $pendingPublicId = '01J' . substr($suffix . str_repeat('A', 23), 0, 23);
    $verifiedPublicId = '01K' . substr($suffix . str_repeat('B', 23), 0, 23);

    $insertRegistration->execute([
        $pendingPublicId, 'VAT', 'DE', str_repeat('C', 17), random_bytes(24),
        'enc-v1', random_bytes(32), 'index-v1', '2026-01-01', null, 'PENDING', null,
    ]);
    $pendingId = (int) $pdo->lastInsertId();

    $insertRegistration->execute([
        $verifiedPublicId, 'VAT', 'CZ', str_repeat('D', 17), random_bytes(24),
        'enc-v1', random_bytes(32), 'index-v1', '2026-02-01', '2026-12-31',
        'VERIFIED', '2026-12-04 10:15:00',
    ]);
    $verifiedId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        'INSERT INTO tax_profile_version_registration (tax_profile_version_id, tax_registration_id, usage_code)
         VALUES (?, ?, ?), (?, ?, ?)',
    )->execute([
        $versionId, $pendingId, 'OSS_IDENTIFICATION',
        $versionId, $verifiedId, 'SELLER_VAT',
    ]);

    $reader = new TaxProfileRegistrationQueryService($database);
    $registrations = $reader->findForProfileVersion($marketContext, 'READER-' . $suffix, 1);
    $eurContext = new MarketContext($marketId, 'CZ', 'CZ', 'cs', new Currency('EUR', 2));
    $eurRegistrations = $reader->findForProfileVersion($eurContext, 'READER-' . $suffix, 1);

    Assert::same(
        array_map(static fn (TaxProfileRegistration $registration): string => $registration->registrationPublicId, $registrations),
        array_map(static fn (TaxProfileRegistration $registration): string => $registration->registrationPublicId, $eurRegistrations),
        'Tax profile registration identity is bound to the market, not to the market currency.',
    );
    Assert::count(2, $registrations);
    $byUsage = [];
    foreach ($registrations as $registration) {
        Assert::type(TaxProfileRegistration::class, $registration);
        $byUsage[$registration->usage->value] = $registration;
    }

    $pending = $byUsage[TaxRegistrationUsage::OssIdentification->value];
    Assert::same(TaxRegistrationVerificationStatus::Pending, $pending->verificationStatus);
    Assert::same('DE', $pending->issuingCountryCode);
    Assert::same(null, $pending->validTo);
    Assert::same(null, $pending->verifiedAt);

    $verified = $byUsage[TaxRegistrationUsage::SellerVat->value];
    Assert::same(TaxRegistrationVerificationStatus::Verified, $verified->verificationStatus);
    Assert::same('2026-12-31', $verified->validTo?->format('Y-m-d'));
    Assert::same('2026-12-04 10:15:00', $verified->verifiedAt?->format('Y-m-d H:i:s'));

    foreach ($registrations as $registration) {
        Assert::false(property_exists($registration, 'identifier'));
        Assert::false(property_exists($registration, 'normalizedIdentifier'));
        Assert::false(property_exists($registration, 'ciphertext'));
        Assert::false(property_exists($registration, 'blindIndex'));
    }

    Assert::same([], $reader->findForProfileVersion($marketContext, 'MISSING-' . $suffix, 1));
    Assert::exception(
        static fn () => $reader->findForProfileVersion($marketContext, 'READER-' . $suffix, 0),
        InvalidArgumentException::class,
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
