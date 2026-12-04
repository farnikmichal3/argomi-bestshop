--TEST--
Tax registration persistence encrypts identifiers and rejects duplicates across HMAC key rotation
--FILE--
<?php

use App\Modules\Tax\Api\Dto\TaxRegistration;
use App\Modules\Tax\Domain\TaxRegistrationAlreadyExists;
use App\Modules\Tax\Infrastructure\Persistence\TaxRegistrationCommandService;
use App\Modules\Tax\Infrastructure\Security\TaxRegistrationIdentifierProtectorFactory;
use App\Modules\Tax\Infrastructure\Security\TaxRegistrationKeyProvider;
use App\Modules\Tax\Infrastructure\Security\TaxRegistrationKeyRing;
use App\Shared\Infrastructure\PublicId\SymfonyUlidGenerator;
use App\Shared\Infrastructure\Transaction\NetteTransaction;
use Tests\Support\IntegrationTestBootstrap;
use Tester\Assert;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$database = $integration->database;
$pdo = $database->getConnection()->getPdo();

$oldKeyRing = new TaxRegistrationKeyRing(
    ['enc-v1' => str_repeat('E', 32)],
    'enc-v1',
    ['index-v1' => str_repeat('I', 32)],
    'index-v1',
);
$rotatedKeyRing = new TaxRegistrationKeyRing(
    [
        'enc-v1' => str_repeat('E', 32),
        'enc-v2' => str_repeat('F', 32),
    ],
    'enc-v2',
    [
        'index-v1' => str_repeat('I', 32),
        'index-v2' => str_repeat('J', 32),
    ],
    'index-v2',
);

$providerFor = static fn (TaxRegistrationKeyRing $keyRing): TaxRegistrationKeyProvider => new class ($keyRing) implements TaxRegistrationKeyProvider {
    public function __construct(private readonly TaxRegistrationKeyRing $keyRing) {}

    public function getKeyRing(): TaxRegistrationKeyRing
    {
        return $this->keyRing;
    }
};

$serviceFor = static fn (TaxRegistrationKeyRing $keyRing): TaxRegistrationCommandService => new TaxRegistrationCommandService(
    $database,
    new NetteTransaction($database),
    new SymfonyUlidGenerator(),
    new TaxRegistrationIdentifierProtectorFactory($providerFor($keyRing)),
);

$identifier = 'DE123456789';
$pdo->beginTransaction();

try {
    $created = $serviceFor($oldKeyRing)->register(
        'VAT',
        'DE',
        $identifier,
        new DateTimeImmutable('2026-01-01'),
    );

    Assert::type(TaxRegistration::class, $created);
    Assert::same('PENDING', $created->verificationStatus);
    Assert::same('index-v1', $created->blindIndexKeyVersion);
    Assert::false(property_exists($created, 'identifier'));
    Assert::false(property_exists($created, 'normalizedIdentifier'));

    $stored = $pdo->prepare(
        'SELECT identifier_ciphertext, identifier_nonce, encryption_key_version,
                identifier_blind_index, blind_index_key_version
         FROM tax_registration
         WHERE public_id = ?',
    );
    $stored->execute([$created->publicId]);
    $row = $stored->fetch(PDO::FETCH_ASSOC);

    Assert::type('array', $row);
    Assert::notSame($identifier, $row['identifier_ciphertext']);
    Assert::same(24, strlen($row['identifier_nonce']));
    Assert::same(32, strlen($row['identifier_blind_index']));
    Assert::same('enc-v1', $row['encryption_key_version']);

    Assert::exception(
        static fn () => $serviceFor($rotatedKeyRing)->register(
            'VAT',
            'DE',
            $identifier,
            new DateTimeImmutable('2026-01-01'),
        ),
        TaxRegistrationAlreadyExists::class,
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
