<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Persistence;

use App\Modules\Tax\Infrastructure\Security\ProtectedTaxIdentifier;
use App\Modules\Tax\Infrastructure\Security\TaxRegistrationIdentifierProtectorFactory;
use App\Shared\Application\Transaction\Transaction;
use App\Shared\Domain\PublicId\PublicId;
use InvalidArgumentException;
use Nette\Database\Explorer;
use Nette\Database\Table\ActiveRow;
use Nette\Database\UniqueConstraintViolationException;
use UnexpectedValueException;

/**
 * Řízeně převádí HMAC blind indexy na aktuální klíčovou verzi.
 *
 * Každý záznam se mění samostatnou transakcí. Výběr je opakovatelný:
 * úspěšně převedené řádky přestanou odpovídat filtru, takže po přerušení
 * stačí spustit další dávku bez uloženého kurzoru.
 */
final readonly class TaxRegistrationBlindIndexReindexService
{
    public function __construct(
        private Explorer $database,
        private Transaction $transaction,
        private TaxRegistrationIdentifierProtectorFactory $protectorFactory,
    ) {}

    /**
     * Zpracuje nejvýše zadaný počet registrací.
     *
     * @throws InvalidArgumentException Při neplatné velikosti dávky.
     */
    public function reindexBatch(int $limit = 100): int
    {
        if ($limit < 1 || $limit > 500) {
            throw new InvalidArgumentException('Velikost dávky musí být v rozsahu 1 až 500.');
        }

        $protector = $this->protectorFactory->create();
        $activeKeyVersion = $protector->activeBlindIndexKeyVersion();

        $candidates = $this->database->table('tax_registration')
            ->where('blind_index_key_version != ?', $activeKeyVersion)
            ->order('id ASC')
            ->limit($limit)
            ->fetchAll();

        $processed = 0;

        foreach ($candidates as $candidate) {
            $registrationId = $this->readPositiveInt($candidate->id, 'identita registrace');
            $expectedKeyVersion = $this->readString($candidate->blind_index_key_version, 'verze HMAC klíče');
            $expectedBlindIndex = $this->readString($candidate->identifier_blind_index, 'HMAC blind index');

            try {
                $changed = $this->transaction->run(function () use (
                    $registrationId,
                    $expectedKeyVersion,
                    $expectedBlindIndex,
                    $protector,
                    $activeKeyVersion,
                ): bool {
                    // No-op UPDATE získá InnoDB výhradní zámek ještě před
                    // vložením auditního záznamu. Zamezí souběžnému lock-upgrade
                    // deadlocku dvou workerů nad stejnou registrací.
                    $this->database->table('tax_registration')
                        ->where('id', $registrationId)
                        ->update(['id' => $registrationId]);

                    // Podmíněné načtení stále chrání proti zastaralému kandidátovi.
                    $registration = $this->database->table('tax_registration')
                        ->where('id', $registrationId)
                        ->where('blind_index_key_version', $expectedKeyVersion)
                        ->where('identifier_blind_index', $expectedBlindIndex)
                        ->fetch();

                    if ($registration === null) {
                        return false;
                    }

                    $publicId = PublicId::fromString(
                        $this->readString($registration->public_id, 'veřejné ID registrace'),
                    );
                    $schemeCode = $this->readString($registration->scheme_code, 'registrační schéma');
                    $countryCode = $this->readString($registration->issuing_country_code, 'kód země');

                    $protected = new ProtectedTaxIdentifier(
                        $this->readString($registration->identifier_ciphertext, 'šifrovaný identifikátor'),
                        $this->readString($registration->identifier_nonce, 'nonce'),
                        $this->readString($registration->encryption_key_version, 'verze šifrovacího klíče'),
                        $expectedBlindIndex,
                        $expectedKeyVersion,
                    );

                    // Dešifrování zároveň ověří AEAD i původní HMAC index.
                    // Nový ciphertext ani nonce se nevytvářejí.
                    $reindexed = $protector->reindexBlindIndex(
                        $protected,
                        $publicId,
                        $schemeCode,
                        $countryCode,
                    );

                    if ($reindexed->blindIndexKeyVersion !== $activeKeyVersion) {
                        throw new UnexpectedValueException('Kryptografická vrstva vrátila neočekávanou verzi HMAC klíče.');
                    }

                    $event = $this->database->table('tax_registration_blind_index_reindex_event')->insert([
                        'tax_registration_id' => $registrationId,
                        'previous_key_version' => $expectedKeyVersion,
                        'new_key_version' => $activeKeyVersion,
                    ]);

                    if (!$event instanceof ActiveRow) {
                        throw new UnexpectedValueException('Databáze nevrátila identitu auditní události.');
                    }

                    $eventId = $this->readPositiveInt($event->id, 'identita auditní události');

                    try {
                        $updated = $this->database->table('tax_registration')
                            ->where('id', $registrationId)
                            ->where('blind_index_key_version', $expectedKeyVersion)
                            ->where('identifier_blind_index', $expectedBlindIndex)
                            ->update([
                                'identifier_blind_index' => $reindexed->blindIndex,
                                'blind_index_key_version' => $reindexed->blindIndexKeyVersion,
                                'tax_registration_blind_index_reindex_event_id' => $eventId,
                            ]);
                    } catch (UniqueConstraintViolationException) {
                        // Kolize nové verze znamená duplicitní identifikátor.
                        // Nepřenášíme původní DB výjimku, která by mohla
                        // obsahovat binární hodnoty indexu.
                        throw new TaxRegistrationBlindIndexReindexCollision();
                    }

                    if ($updated !== 1) {
                        throw new TaxRegistrationBlindIndexReindexConflict();
                    }

                    return true;
                });
            } catch (TaxRegistrationBlindIndexReindexConflict) {
                // Jiný worker vyhrál optimistický souboj. Auditní INSERT
                // se díky výjimce vrátil zpět; další běh zbytek znovu načte.
                continue;
            }

            if ($changed) {
                $processed++;
            }
        }

        return $processed;
    }

    /**
     * Počet řádků, které ještě nepoužívají aktivní HMAC verzi.
     */
    public function countPending(): int
    {
        $activeKeyVersion = $this->protectorFactory->create()->activeBlindIndexKeyVersion();

        return $this->database->table('tax_registration')
            ->where('blind_index_key_version != ?', $activeKeyVersion)
            ->count('*');
    }

    /**
     * Počet registrací, které stále vyžadují konkrétní HMAC klíč.
     *
     * Nulový výsledek je nutná podmínka pro vyřazení klíče, nikoliv
     * automatické povolení jeho smazání z provozní konfigurace.
     */
    public function countRegistrationsUsingKeyVersion(string $keyVersion): int
    {
        if (preg_match('/\A[A-Za-z][A-Za-z0-9_.-]{0,31}\z/', $keyVersion) !== 1) {
            throw new InvalidArgumentException('Verze HMAC klíče nemá platný formát.');
        }

        return $this->database->table('tax_registration')
            ->where('blind_index_key_version', $keyVersion)
            ->count('*');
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
}
