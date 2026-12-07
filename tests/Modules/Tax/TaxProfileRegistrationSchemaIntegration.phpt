--TEST--
Tax profile versions, protected registrations and verification history enforce lifecycle and append-only invariants
--FILE--
<?php

use Nette\Database\Explorer;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);

/** @var Explorer $database */
$database = $integration->database;
$pdo = $database->getConnection()->getPdo();

$tableCount = (int) $pdo->query(
    "SELECT COUNT(*)
     FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_TYPE = 'BASE TABLE'
       AND TABLE_NAME <> 'migrations'",
)->fetchColumn();
Tester\Assert::same(80, $tableCount, 'The typed scenario catalog and inventory reservations add seven application tables to the existing schema.');

$marketId = (int) $pdo->query("SELECT id FROM sales_market WHERE code = 'CZ'")->fetchColumn();
Tester\Assert::true($marketId > 0);

$suffix = bin2hex(random_bytes(6));
$email = 'tax-schema-' . $suffix . '@example.invalid';
$pdo->beginTransaction();

try {
    $pdo->prepare(
        'INSERT INTO admin_user (email, password_hash) VALUES (?, ?)',
    )->execute([$email, password_hash('not-a-real-password', PASSWORD_DEFAULT)]);
    $adminId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        'INSERT INTO tax_profile (sales_market_id, code, scenario_code, name) VALUES (?, ?, ?, ?)',
    )->execute([$marketId, 'test-' . $suffix, 'DOMESTIC_B2C_GOODS', 'Test tax profile']);
    $profileId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        "INSERT INTO tax_profile_version (tax_profile_id, version_no, status, change_reason)
         VALUES (?, 1, 'DRAFT', 'Initial draft')",
    )->execute([$profileId]);
    $versionId = (int) $pdo->lastInsertId();

    $registrationPublicId = '01J' . strtoupper(substr($suffix, 0, 23));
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
        'DE',
        str_repeat('C', 17),
        str_repeat('N', 24),
        'enc-v1',
        str_repeat('I', 32),
        'index-v1',
        '2026-01-01',
        'PENDING',
    ]);
    $registrationId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        'INSERT INTO tax_profile_version_registration (tax_profile_version_id, tax_registration_id, usage_code)
         VALUES (?, ?, ?)',
    )->execute([$versionId, $registrationId, 'OSS_IDENTIFICATION']);

    $pdo->prepare(
        "INSERT INTO tax_registration_verification_event (
            tax_registration_id, verification_schema, event_status,
            requested_at, responded_at, provider_code, external_reference,
            actor_type, metadata
         ) VALUES (?, ?, 'UNAVAILABLE', ?, ?, ?, ?, 'INTEGRATION', JSON_OBJECT('transport', 'timeout'))",
    )->execute([
        $registrationId,
        'VIES',
        '2026-12-04 10:00:00',
        '2026-12-04 10:00:05',
        'VIES',
        'request-' . $suffix,
    ]);
    $eventId = (int) $pdo->lastInsertId();

    $projectionStatus = (string) $pdo->query(
        'SELECT verification_status FROM tax_registration WHERE id = ' . $registrationId,
    )->fetchColumn();
    Tester\Assert::same('PENDING', $projectionStatus, 'A technical VIES outage must not turn into a rejected registration.');

    $duplicateError = null;
    try {
        $pdo->prepare(
            'INSERT INTO tax_registration (
                public_id, scheme_code, issuing_country_code,
                identifier_ciphertext, identifier_nonce, encryption_key_version,
                identifier_blind_index, blind_index_key_version, valid_from
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        )->execute([
            '01K' . strtoupper(substr($suffix, 0, 23)),
            'VAT',
            'DE',
            str_repeat('D', 17),
            str_repeat('M', 24),
            'enc-v1',
            str_repeat('I', 32),
            'index-v1',
            '2026-01-01',
        ]);
    } catch (PDOException $exception) {
        $duplicateError = $exception;
    }
    Tester\Assert::true($duplicateError instanceof PDOException, 'Blind-index uniqueness must reject a duplicate registration identity.');
    Tester\Assert::same('23000', (string) $duplicateError->getCode());

    $registrationMutation = null;
    try {
        $pdo->prepare('UPDATE tax_registration SET valid_to = ? WHERE id = ?')
            ->execute(['2026-12-31', $registrationId]);
    } catch (PDOException $exception) {
        $registrationMutation = $exception;
    }
    Tester\Assert::true($registrationMutation instanceof PDOException, 'Registration identity and validity are corrected by superseding, not mutation.');
    Tester\Assert::same('45000', (string) $registrationMutation->getCode());

    $eventMutation = null;
    try {
        $pdo->prepare('UPDATE tax_registration_verification_event SET event_status = ? WHERE id = ?')
            ->execute(['REJECTED', $eventId]);
    } catch (PDOException $exception) {
        $eventMutation = $exception;
    }
    Tester\Assert::true($eventMutation instanceof PDOException, 'Verification history is append-only.');
    Tester\Assert::same('45000', (string) $eventMutation->getCode());

    $eventDelete = null;
    try {
        $pdo->prepare('DELETE FROM tax_registration_verification_event WHERE id = ?')->execute([$eventId]);
    } catch (PDOException $exception) {
        $eventDelete = $exception;
    }
    Tester\Assert::true($eventDelete instanceof PDOException, 'Verification history cannot be deleted.');
    Tester\Assert::same('45000', (string) $eventDelete->getCode());

    $pdo->prepare(
        "UPDATE tax_profile_version
         SET status = 'PUBLISHED', effective_from = ?, published_at = ?, admin_user_id = ?, is_enabled = 0
         WHERE id = ?",
    )->execute(['2026-01-01', '2026-12-04 10:01:00', $adminId, $versionId]);

    $publishedMutation = null;
    try {
        $pdo->prepare('UPDATE tax_profile_version SET is_enabled = 0 WHERE id = ?')->execute([$versionId]);
    } catch (PDOException $exception) {
        $publishedMutation = $exception;
    }
    Tester\Assert::true($publishedMutation instanceof PDOException, 'Published profile versions are immutable.');
    Tester\Assert::same('45000', (string) $publishedMutation->getCode());

    $linkDelete = null;
    try {
        $pdo->prepare(
            'DELETE FROM tax_profile_version_registration WHERE tax_profile_version_id = ? AND tax_registration_id = ?',
        )->execute([$versionId, $registrationId]);
    } catch (PDOException $exception) {
        $linkDelete = $exception;
    }
    Tester\Assert::true($linkDelete instanceof PDOException, 'Published registration assignments are immutable.');
    Tester\Assert::same('45000', (string) $linkDelete->getCode());

    $publishedCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM tax_profile_version
         WHERE id = " . $versionId . " AND status = 'PUBLISHED'",
    )->fetchColumn();
    Tester\Assert::same(1, $publishedCount);
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo "OK\n";
?>
--EXPECT--
OK
