--TEST--
Tax registration HMAC blind-index reindex is audited, resumable, idempotent and collision-safe
--FILE--
<?php

use App\Modules\Tax\Infrastructure\Persistence\TaxRegistrationBlindIndexReindexCollision;
use App\Modules\Tax\Infrastructure\Persistence\TaxRegistrationBlindIndexReindexService;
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
    ['enc-v1' => str_repeat('E', 32)],
    'enc-v1',
    [
        'index-v1' => str_repeat('I', 32),
        'index-v2' => str_repeat('J', 32),
    ],
    'index-v2',
);
$newOnlyKeyRing = new TaxRegistrationKeyRing(
    ['enc-v1' => str_repeat('E', 32)],
    'enc-v1',
    ['index-v2' => str_repeat('J', 32)],
    'index-v2',
);

$providerFor = static fn (TaxRegistrationKeyRing $keyRing): TaxRegistrationKeyProvider => new class ($keyRing) implements TaxRegistrationKeyProvider {
    public function __construct(private readonly TaxRegistrationKeyRing $keyRing) {}

    public function getKeyRing(): TaxRegistrationKeyRing
    {
        return $this->keyRing;
    }
};
$factoryFor = static fn (TaxRegistrationKeyRing $keyRing): TaxRegistrationIdentifierProtectorFactory => new TaxRegistrationIdentifierProtectorFactory(
    $providerFor($keyRing),
);
$register = static fn (TaxRegistrationKeyRing $keyRing, string $identifier) => (new TaxRegistrationCommandService(
    $database,
    new NetteTransaction($database),
    new SymfonyUlidGenerator(),
    $factoryFor($keyRing),
))->register(
    'VAT',
    'DE',
    $identifier,
    new DateTimeImmutable('2026-01-01'),
);

$pdo->beginTransaction();

try {
    $registrations = [];
    foreach (['DE123456701', 'DE123456702', 'DE123456703'] as $identifier) {
        $registrations[] = $register($oldKeyRing, $identifier);
    }

    $first = $database->table('tax_registration')
        ->where('public_id', $registrations[0]->publicId)
        ->fetch();
    Assert::notNull($first);
    $originalCiphertext = $first->identifier_ciphertext;
    $originalNonce = $first->identifier_nonce;
    $originalEncryptionVersion = $first->encryption_key_version;

    $reindex = new TaxRegistrationBlindIndexReindexService(
        $database,
        new NetteTransaction($database),
        $factoryFor($rotatedKeyRing),
    );

    // První běh zpracuje pouze dvě položky. Nová instance pokračuje bez kurzoru.
    Assert::same(2, $reindex->reindexBatch(2));
    Assert::same(1, $reindex->countPending());
    Assert::same(2, $reindex->countRegistrationsUsingKeyVersion('index-v2'));
    Assert::same(1, $reindex->countRegistrationsUsingKeyVersion('index-v1'));

    $restartedReindex = new TaxRegistrationBlindIndexReindexService(
        $database,
        new NetteTransaction($database),
        $factoryFor($rotatedKeyRing),
    );
    Assert::same(1, $restartedReindex->reindexBatch(2));
    Assert::same(0, $restartedReindex->countPending());
    Assert::same(0, $restartedReindex->countRegistrationsUsingKeyVersion('index-v1'));
    Assert::same(0, $restartedReindex->reindexBatch(2));

    $updated = $database->table('tax_registration')
        ->where('public_id', $registrations[0]->publicId)
        ->fetch();
    Assert::notNull($updated);
    Assert::same($originalCiphertext, $updated->identifier_ciphertext);
    Assert::same($originalNonce, $updated->identifier_nonce);
    Assert::same($originalEncryptionVersion, $updated->encryption_key_version);
    Assert::same('index-v2', $updated->blind_index_key_version);
    Assert::notSame($first->identifier_blind_index, $updated->identifier_blind_index);

    $revealed = $factoryFor($rotatedKeyRing)->create()->reveal(
        new \App\Modules\Tax\Infrastructure\Security\ProtectedTaxIdentifier(
            $updated->identifier_ciphertext,
            $updated->identifier_nonce,
            $updated->encryption_key_version,
            $updated->identifier_blind_index,
            $updated->blind_index_key_version,
        ),
        \App\Shared\Domain\PublicId\PublicId::fromString($updated->public_id),
        $updated->scheme_code,
        $updated->issuing_country_code,
    );
    Assert::same('DE123456701', $revealed);

    $events = $database->table('tax_registration_blind_index_reindex_event')
        ->where('tax_registration_id', (int) $updated->id)
        ->order('id ASC')
        ->fetchAll();
    Assert::same(1, count($events));
    Assert::same('index-v1', $events[0]->previous_key_version);
    Assert::same('index-v2', $events[0]->new_key_version);
    Assert::false(array_key_exists('identifier_blind_index', $events[0]->toArray()));
    Assert::false(array_key_exists('identifier_ciphertext', $events[0]->toArray()));

    // Přímá změna indexu bez auditní události je blokována databázovým triggerem.
    Assert::exception(
        static fn () => $pdo->prepare(
            'UPDATE tax_registration SET identifier_blind_index = ? WHERE id = ?',
        )->execute([str_repeat("\xFF", 32), (int) $updated->id]),
        PDOException::class,
    );

    Assert::exception(
        static fn () => $pdo->exec(
            'UPDATE tax_registration_blind_index_reindex_event SET new_key_version = "index-v3" WHERE id = ' . (int) $events[0]->id,
        ),
        PDOException::class,
    );
    Assert::exception(
        static fn () => $pdo->exec(
            'DELETE FROM tax_registration_blind_index_reindex_event WHERE id = ' . (int) $events[0]->id,
        ),
        PDOException::class,
    );

    // Simulace duplicitních registrací vzniklých mimo koordinovanou rotaci.
    // Reindex na unikátní index narazí a musí vrátit zpět i auditní INSERT.
    $collisionIdentifier = 'DE987654321';
    $oldRegistration = $register($oldKeyRing, $collisionIdentifier);
    $newVersionDuplicate = $register($newOnlyKeyRing, $collisionIdentifier);
    $oldRow = $database->table('tax_registration')
        ->where('public_id', $oldRegistration->publicId)
        ->fetch();
    $duplicateRow = $database->table('tax_registration')
        ->where('public_id', $newVersionDuplicate->publicId)
        ->fetch();
    Assert::notNull($oldRow);
    Assert::notNull($duplicateRow);

    $auditCountBeforeCollision = $database->table('tax_registration_blind_index_reindex_event')
        ->where('tax_registration_id', (int) $oldRow->id)
        ->count('*');

    Assert::exception(
        static fn () => $restartedReindex->reindexBatch(1),
        TaxRegistrationBlindIndexReindexCollision::class,
    );

    $oldRowAfterCollision = $database->table('tax_registration')
        ->where('id', (int) $oldRow->id)
        ->fetch();
    Assert::same('index-v1', $oldRowAfterCollision->blind_index_key_version);
    Assert::same($auditCountBeforeCollision, $database->table('tax_registration_blind_index_reindex_event')
        ->where('tax_registration_id', (int) $oldRow->id)
        ->count('*'));
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo "OK\n";
?>
--EXPECT--
OK
