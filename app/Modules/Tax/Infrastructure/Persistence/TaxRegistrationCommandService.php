<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Persistence;

use App\Modules\Tax\Api\Dto\TaxRegistration;
use App\Modules\Tax\Api\TaxRegistrationWriter;
use App\Modules\Tax\Domain\TaxRegistrationAlreadyExists;
use App\Modules\Tax\Infrastructure\Security\TaxRegistrationIdentifierProtectorFactory;
use App\Shared\Application\Transaction\Transaction;
use App\Shared\Domain\PublicId\PublicIdGenerator;
use DateTimeImmutable;
use Nette\Database\Explorer;
use Nette\Database\UniqueConstraintViolationException;
use RuntimeException;

/**
 * Transakční zápis registrace. Citlivý identifikátor se nikdy neukládá
 * ani nevrací v otevřené podobě.
 */
final readonly class TaxRegistrationCommandService implements TaxRegistrationWriter
{
    public function __construct(
        private Explorer $database,
        private Transaction $transaction,
        private PublicIdGenerator $publicIdGenerator,
        private TaxRegistrationIdentifierProtectorFactory $protectorFactory,
    ) {}

    public function register(
        string $schemeCode,
        string $issuingCountryCode,
        string $normalizedIdentifier,
        DateTimeImmutable $validFrom,
    ): TaxRegistration {
        $this->assertInput($schemeCode, $issuingCountryCode, $normalizedIdentifier);

        return $this->transaction->run(function () use (
            $schemeCode,
            $issuingCountryCode,
            $normalizedIdentifier,
            $validFrom,
        ): TaxRegistration {
            // Advisory lock serializuje zápisy i při souběžné rotaci HMAC klíče.
            // Název zámku neobsahuje identifikátor ani jiné osobní údaje.
            $lockName = 'argomi-tax-reg-' . substr(
                hash('sha256', $schemeCode . "\0" . $issuingCountryCode),
                0,
                40,
            );
            $lock = $this->database->query('SELECT GET_LOCK(?, 10) AS acquired', $lockName)->fetch();

            if ($lock === null || (int) $lock->acquired !== 1) {
                throw new RuntimeException('Nepodařilo se bezpečně zamknout identitu daňové registrace.');
            }

            try {
                $publicId = $this->publicIdGenerator->generate();
                $protector = $this->protectorFactory->create();
                $protected = $protector->protect(
                    $publicId,
                    $schemeCode,
                    $issuingCountryCode,
                    $normalizedIdentifier,
                );

                // Kontrola všech klíčových verzí v aktuálním key ringu zachytí
                // duplicitu i tehdy, když starší záznam používá předchozí HMAC klíč.
                foreach ($protector->createBlindIndexes(
                    $schemeCode,
                    $issuingCountryCode,
                    $normalizedIdentifier,
                ) as $keyVersion => $blindIndex) {
                    $duplicate = $this->database->table('tax_registration')
                        ->where('scheme_code', $schemeCode)
                        ->where('issuing_country_code', $issuingCountryCode)
                        ->where('blind_index_key_version', $keyVersion)
                        ->where('identifier_blind_index', $blindIndex)
                        ->fetch();

                    if ($duplicate !== null) {
                        throw new TaxRegistrationAlreadyExists();
                    }
                }

                try {
                    $this->database->table('tax_registration')->insert([
                        'public_id' => $publicId->toString(),
                        'scheme_code' => $schemeCode,
                        'issuing_country_code' => $issuingCountryCode,
                        'identifier_ciphertext' => $protected->ciphertext,
                        'identifier_nonce' => $protected->nonce,
                        'encryption_key_version' => $protected->encryptionKeyVersion,
                        'identifier_blind_index' => $protected->blindIndex,
                        'blind_index_key_version' => $protected->blindIndexKeyVersion,
                        'valid_from' => $validFrom->format('Y-m-d'),
                        'verification_status' => 'PENDING',
                    ]);
                } catch (UniqueConstraintViolationException) {
                    // Kryje i souběh s jinou cestou zápisu. Chybová zpráva je bezpečná.
                    throw new TaxRegistrationAlreadyExists();
                }

                return new TaxRegistration(
                    $publicId->toString(),
                    $schemeCode,
                    $issuingCountryCode,
                    $validFrom->setTime(0, 0),
                    'PENDING',
                    $protected->encryptionKeyVersion,
                    $protected->blindIndexKeyVersion,
                );
            } finally {
                $released = $this->database->query(
                    'SELECT RELEASE_LOCK(?) AS released',
                    $lockName,
                )->fetch();

                if ($released === null || (int) $released->released !== 1) {
                    throw new RuntimeException('Nepodařilo se uvolnit zámek identity daňové registrace.');
                }
            }
        });
    }

    private function assertInput(
        string $schemeCode,
        string $issuingCountryCode,
        string $normalizedIdentifier,
    ): void {
        if (preg_match('/\A[A-Z0-9][A-Z0-9_.-]{0,31}\z/', $schemeCode) !== 1) {
            throw new \InvalidArgumentException('Kód registračního schématu nemá platný formát.');
        }

        if (preg_match('/\A[A-Z]{2}\z/', $issuingCountryCode) !== 1) {
            throw new \InvalidArgumentException('Vydávající země musí být dvoupísmenný ISO kód.');
        }

        if (
            preg_match('/\A[\x21-\x7E]{1,128}\z/', $normalizedIdentifier) !== 1
            || strtoupper($normalizedIdentifier) !== $normalizedIdentifier
        ) {
            throw new \InvalidArgumentException('Identifikátor musí být předem normalizovaný neprázdný ASCII řetězec bez whitespace.');
        }
    }
}
