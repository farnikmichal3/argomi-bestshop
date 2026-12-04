--TEST--
Tax registration catalog exposes only safe metadata for admin selection
--FILE--
<?php

use App\\Modules\\Tax\\Infrastructure\\Persistence\\TaxRegistrationCatalogQueryService;
use App\\Modules\\Tax\\Api\\TaxRegistrationVerificationStatus;
use Nette\\Database\\Explorer;
use Tests\\Support\\IntegrationTestBootstrap;
use Tester\\Assert;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);

/** @var Explorer $database */
$database = $integration->database;
$pdo = $database->getConnection()->getPdo();
$suffix = strtoupper(bin2hex(random_bytes(6)));
$publicId = '01J' . substr($suffix . str_repeat('A', 23), 0, 23);
$pdo->beginTransaction();

try {
    $pdo->prepare(
        'INSERT INTO tax_registration (
            public_id, scheme_code, issuing_country_code,
            identifier_ciphertext, identifier_nonce, encryption_key_version,
            identifier_blind_index, blind_index_key_version,
            valid_from, verification_status
         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
    )->execute([
        $publicId,
        'VAT',
        'DE',
        str_repeat('X', 17),
        random_bytes(24),
        'enc-v1',
        random_bytes(32),
        'index-v1',
        '2026-01-01',
        'PENDING',
    ]);

    $registrations = (new TaxRegistrationCatalogQueryService($database))->findAll();
    $matches = array_values(array_filter(
        $registrations,
        static fn ($registration): bool => $registration->publicId === $publicId,
    ));

    Assert::count(1, $matches);
    Assert::same('VAT', $matches[0]->schemeCode);
    Assert::same('DE', $matches[0]->issuingCountryCode);
    Assert::same('2026-01-01', $matches[0]->validFrom->format('Y-m-d'));
    Assert::same(TaxRegistrationVerificationStatus::Pending, $matches[0]->verificationStatus);
    Assert::same(null, $matches[0]->verifiedAt);
    Assert::false(property_exists($matches[0], 'identifier'));
    Assert::false(property_exists($matches[0], 'ciphertext'));
    Assert::false(property_exists($matches[0], 'blindIndex'));
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo "OK\\n";
?>
--EXPECT--
OK
