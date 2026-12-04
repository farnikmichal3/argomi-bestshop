--TEST--
Tax identifier reveal requires a current dedicated privilege and commits an append-only audit event before returning plaintext
--FILE--
<?php

use App\Modules\Tax\Api\TaxIdentifierAccessPurpose;
use App\Modules\Tax\Application\TaxPermissionResolver;
use App\Modules\Tax\Infrastructure\Persistence\TaxRegistrationCommandService;
use App\Modules\Tax\Infrastructure\Persistence\TaxRegistrationIdentifierRevealService;
use App\Modules\Tax\Infrastructure\Security\TaxPermissionService;
use App\Modules\Tax\Infrastructure\Security\TaxRegistrationIdentifierProtectorFactory;
use App\Modules\Tax\Infrastructure\Security\TaxRegistrationKeyProvider;
use App\Modules\Tax\Infrastructure\Security\TaxRegistrationKeyRing;
use App\Shared\Infrastructure\PublicId\SymfonyUlidGenerator;
use App\Shared\Infrastructure\Transaction\NetteTransaction;
use Nette\Security\IIdentity;
use Nette\Security\SimpleIdentity;
use Nette\Security\User;
use Nette\Security\UserStorage;
use Tests\Support\IntegrationTestBootstrap;
use Tester\Assert;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$database = $integration->database;
$pdo = $database->getConnection()->getPdo();

$keyRing = new TaxRegistrationKeyRing(
    ['enc-v1' => str_repeat('E', 32)],
    'enc-v1',
    ['index-v1' => str_repeat('I', 32)],
    'index-v1',
);
$keyProvider = new class ($keyRing) implements TaxRegistrationKeyProvider {
    public function __construct(private readonly TaxRegistrationKeyRing $keyRing) {}

    public function getKeyRing(): TaxRegistrationKeyRing
    {
        return $this->keyRing;
    }
};
$protectorFactory = new TaxRegistrationIdentifierProtectorFactory($keyProvider);

$pdo->beginTransaction();

try {
    $role = $database->table('admin_role')
        ->where('code', 'tax_identifier_revealer')
        ->fetch();
    Assert::notNull($role);

    $email = 'tax-reveal-' . bin2hex(random_bytes(8)) . '@example.invalid';
    $database->table('admin_user')->insert([
        'email' => $email,
        'password_hash' => password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT),
        'status' => 'active',
    ]);

    $admin = $database->table('admin_user')->where('email', $email)->fetch();
    Assert::notNull($admin);
    $adminId = (int) $admin->id;

    $database->table('admin_user_role')->insert([
        'admin_user_id' => $adminId,
        'admin_role_id' => (int) $role->id,
    ]);

    $identifier = 'DE123456789';
    $registration = (new TaxRegistrationCommandService(
        $database,
        new NetteTransaction($database),
        new SymfonyUlidGenerator(),
        $protectorFactory,
    ))->register(
        'VAT',
        'DE',
        $identifier,
        new DateTimeImmutable('2026-01-01'),
    );

    // In-memory UserStorage keeps the real Nette User API without starting
    // PHP's native session after PHPT output began.
    $storage = new class implements UserStorage {
        private bool $authenticated = false;

        private ?IIdentity $identity = null;

        public function saveAuthentication(IIdentity $identity): void
        {
            $this->authenticated = true;
            $this->identity = $identity;
        }

        public function clearAuthentication(bool $clearIdentity): void
        {
            $this->authenticated = false;
            if ($clearIdentity) {
                $this->identity = null;
            }
        }

        public function getState(): array
        {
            return [$this->authenticated, $this->identity, null];
        }

        public function setExpiration(?string $expire, bool $clearIdentity): void
        {
        }
    };
    $user = new User($storage);
    $user->login(new SimpleIdentity($adminId, ['tax_identifier_revealer'], []));
    $permission = new TaxPermissionService($user, new TaxPermissionResolver());
    $service = new TaxRegistrationIdentifierRevealService(
        $database,
        new NetteTransaction($database),
        $user,
        $permission,
        $protectorFactory,
    );

    Assert::same(
        $identifier,
        $service->reveal($registration->publicId, TaxIdentifierAccessPurpose::ComplianceReview),
    );

    $storedRegistration = $database->table('tax_registration')
        ->where('public_id', $registration->publicId)
        ->fetch();
    Assert::notNull($storedRegistration);

    $event = $database->table('tax_registration_identifier_access_event')
        ->where('tax_registration_id', (int) $storedRegistration->id)
        ->fetch();
    Assert::notNull($event);
    Assert::same($adminId, (int) $event->admin_user_id);
    Assert::same('COMPLIANCE_REVIEW', $event->purpose_code);

    $eventColumns = array_keys($event->toArray());
    Assert::same([
        'id',
        'tax_registration_id',
        'admin_user_id',
        'purpose_code',
        'accessed_at',
        'recorded_at',
    ], $eventColumns);

    $countBeforeDeniedAttempt = (int) $pdo->query(
        'SELECT COUNT(*) FROM tax_registration_identifier_access_event',
    )->fetchColumn();

    // Simuluje odebrání role po přihlášení: session ještě roli obsahuje,
    // ale aktuální databázové oprávnění už přístup nepovolí.
    $database->table('admin_user_role')
        ->where('admin_user_id', $adminId)
        ->where('admin_role_id', (int) $role->id)
        ->delete();

    Assert::exception(
        static fn () => $service->reveal(
            $registration->publicId,
            TaxIdentifierAccessPurpose::RegistrationVerification,
        ),
        RuntimeException::class,
        'Citlivý identifikátor není dostupný.',
    );

    $countAfterDeniedAttempt = (int) $pdo->query(
        'SELECT COUNT(*) FROM tax_registration_identifier_access_event',
    )->fetchColumn();
    Assert::same($countBeforeDeniedAttempt, $countAfterDeniedAttempt);

    Assert::exception(
        static fn () => $pdo->exec(
            'UPDATE tax_registration_identifier_access_event SET purpose_code = "DATA_CORRECTION" WHERE id = ' . (int) $event->id,
        ),
        PDOException::class,
    );

    Assert::exception(
        static fn () => $pdo->exec(
            'DELETE FROM tax_registration_identifier_access_event WHERE id = ' . (int) $event->id,
        ),
        PDOException::class,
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
