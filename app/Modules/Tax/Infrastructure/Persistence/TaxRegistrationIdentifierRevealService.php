<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Persistence;

use App\Modules\Tax\Api\TaxIdentifierAccessPurpose;
use App\Modules\Tax\Api\TaxPermission;
use App\Modules\Tax\Api\TaxRegistrationIdentifierReader;
use App\Modules\Tax\Infrastructure\Security\ProtectedTaxIdentifier;
use App\Modules\Tax\Infrastructure\Security\TaxRegistrationIdentifierProtectorFactory;
use App\Shared\Application\Transaction\Transaction;
use App\Shared\Domain\PublicId\PublicId;
use DateTimeImmutable;
use DateTimeZone;
use Nette\Database\Explorer;
use Nette\Security\User;
use RuntimeException;
use UnexpectedValueException;

/**
 * Jediná aplikační cesta k otevřenému DIČ.
 *
 * Aktér se nikdy nepřebírá od volajícího: odvozuje se z Nette identity.
 * Oprávnění se kontroluje proti session i aktuálnímu DB přiřazení role.
 * Audit a načtení plaintextu probíhají v jedné transakci; hodnota opustí
 * službu až po úspěšném commitu auditní události.
 */
final readonly class TaxRegistrationIdentifierRevealService implements TaxRegistrationIdentifierReader
{
    private const REVEAL_ROLE = 'tax_identifier_revealer';

    public function __construct(
        private Explorer $database,
        private Transaction $transaction,
        private User $user,
        private TaxPermission $permission,
        private TaxRegistrationIdentifierProtectorFactory $protectorFactory,
    ) {}

    public function reveal(
        string $registrationPublicId,
        TaxIdentifierAccessPurpose $purpose,
    ): string {
        if (!$this->permission->canRevealIdentifiers()) {
            throw self::unavailable();
        }

        $adminUserId = $this->readAuthenticatedAdminId();

        try {
            $publicId = PublicId::fromString($registrationPublicId);
        } catch (\InvalidArgumentException) {
            throw self::unavailable();
        }

        return $this->transaction->run(function () use ($adminUserId, $publicId, $purpose): string {
            $this->lockAndVerifyAdministrator($adminUserId);

            $registration = $this->database->table('tax_registration')
                ->select(
                    'id, public_id, scheme_code, issuing_country_code, identifier_ciphertext, ' .
                    'identifier_nonce, encryption_key_version, identifier_blind_index, blind_index_key_version',
                )
                ->where('public_id', $publicId->toString())
                ->fetch();

            if ($registration === null) {
                throw self::unavailable();
            }

            $registrationId = $this->readPositiveInt($registration->id, 'identita registrace');
            $storedPublicId = $this->readString($registration->public_id, 'veřejné ID registrace');
            $schemeCode = $this->readString($registration->scheme_code, 'registrační schéma');
            $countryCode = $this->readString($registration->issuing_country_code, 'kód země');

            if (!hash_equals($publicId->toString(), $storedPublicId)) {
                throw self::unavailable();
            }

            $protected = new ProtectedTaxIdentifier(
                $this->readString($registration->identifier_ciphertext, 'šifrovaný identifikátor'),
                $this->readString($registration->identifier_nonce, 'nonce'),
                $this->readString($registration->encryption_key_version, 'verze šifrovacího klíče'),
                $this->readString($registration->identifier_blind_index, 'HMAC blind index'),
                $this->readString($registration->blind_index_key_version, 'verze HMAC klíče'),
            );

            $identifier = $this->protectorFactory->create()->reveal(
                $protected,
                $publicId,
                $schemeCode,
                $countryCode,
            );

            // Bez úspěšného auditního INSERTu transakce selže a plaintext se nevrátí.
            $this->database->table('tax_registration_identifier_access_event')->insert([
                'tax_registration_id' => $registrationId,
                'admin_user_id' => $adminUserId,
                'purpose_code' => $purpose->value,
                'accessed_at' => new DateTimeImmutable('now', new DateTimeZone('UTC')),
            ]);

            return $identifier;
        });
    }

    private function readAuthenticatedAdminId(): int
    {
        $id = $this->user->getId();
        if (is_int($id) && $id > 0) {
            return $id;
        }

        if (is_string($id) && ctype_digit($id) && (int) $id > 0) {
            return (int) $id;
        }

        throw self::unavailable();
    }

    private function lockAndVerifyAdministrator(int $adminUserId): void
    {
        // No-op UPDATE získá InnoDB zámek; deaktivace účtu nemůže proběhnout
        // mezi kontrolou identity, auditem a vrácením citlivého údaje.
        $this->database->table('admin_user')
            ->where('id', $adminUserId)
            ->where('status', 'active')
            ->update(['status' => 'active']);

        if ($this->database->table('admin_user')
            ->where('id', $adminUserId)
            ->where('status', 'active')
            ->fetch() === null) {
            throw self::unavailable();
        }

        $role = $this->database->table('admin_role')
            ->where('code', self::REVEAL_ROLE)
            ->fetch();

        if ($role === null) {
            throw self::unavailable();
        }

        $roleId = $this->readPositiveInt($role->id, 'identita oprávnění');
        $assignment = $this->database->table('admin_user_role')
            ->where('admin_user_id', $adminUserId)
            ->where('admin_role_id', $roleId)
            ->fetch();

        if ($assignment === null) {
            throw self::unavailable();
        }

        // Zámek přiřazení zabrání souběžnému odebrání oprávnění před auditem.
        $this->database->table('admin_user_role')
            ->where('admin_user_id', $adminUserId)
            ->where('admin_role_id', $roleId)
            ->update(['admin_role_id' => $roleId]);

        // Znovunačtení po získání zámku zachytí souběžné odebrání role.
        if ($this->database->table('admin_user_role')
            ->where('admin_user_id', $adminUserId)
            ->where('admin_role_id', $roleId)
            ->fetch() === null) {
            throw self::unavailable();
        }
    }

    private function readPositiveInt(mixed $value, string $field): int
    {
        if (is_int($value) && $value > 0) {
            return $value;
        }

        if (is_string($value) && ctype_digit($value) && (int) $value > 0) {
            return (int) $value;
        }

        throw new UnexpectedValueException(sprintf('Daňová registrace obsahuje neplatné pole %s.', $field));
    }

    private function readString(mixed $value, string $field): string
    {
        if (!is_string($value) || $value === '') {
            throw new UnexpectedValueException(sprintf('Daňová registrace obsahuje neplatné pole %s.', $field));
        }

        return $value;
    }

    private static function unavailable(): RuntimeException
    {
        // Stejná odpověď pro nepovolený přístup i neexistující registraci
        // omezuje možnost enumerace veřejných identifikátorů.
        return new RuntimeException('Citlivý identifikátor není dostupný.');
    }
}
