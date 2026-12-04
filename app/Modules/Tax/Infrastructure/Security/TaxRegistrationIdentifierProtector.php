<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Security;

use App\Shared\Domain\PublicId\PublicId;
use InvalidArgumentException;
use RuntimeException;

/**
 * Ochrana normalizovaných daňových identifikátorů.
 *
 * Klíče se předávají z externí správy tajemství; tato třída je nikde nenačítá
 * z repozitáře, databáze ani logů.
 */
final readonly class TaxRegistrationIdentifierProtector
{
    /**
     * @param array<string, string> $encryptionKeys Verze => 32bajtový AEAD klíč.
     * @param array<string, string> $blindIndexKeys Verze => samostatný HMAC klíč.
     */
    public function __construct(
        private array $encryptionKeys,
        private string $activeEncryptionKeyVersion,
        private array $blindIndexKeys,
        private string $activeBlindIndexKeyVersion,
    ) {
        if (!extension_loaded('sodium')) {
            throw new RuntimeException('Pro ochranu daňových registrací je vyžadováno ext-sodium.');
        }

        $this->validateKeyRing($encryptionKeys, SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES, false);
        $this->validateKeyRing($blindIndexKeys, 32, true);

        if (!isset($encryptionKeys[$activeEncryptionKeyVersion])) {
            throw new InvalidArgumentException('Aktivní verze šifrovacího klíče není dostupná.');
        }

        if (!isset($blindIndexKeys[$activeBlindIndexKeyVersion])) {
            throw new InvalidArgumentException('Aktivní verze HMAC klíče není dostupná.');
        }
    }

    /**
     * Zašifruje již normalizovaný identifikátor a vytvoří samostatný HMAC blind index.
     */
    public function protect(
        PublicId $registrationId,
        string $schemeCode,
        string $issuingCountryCode,
        string $normalizedIdentifier,
    ): ProtectedTaxIdentifier {
        $this->assertContext($schemeCode, $issuingCountryCode);
        self::assertNormalizedIdentifier($normalizedIdentifier);

        $nonce = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $associatedData = $this->buildAssociatedData($registrationId, $schemeCode, $issuingCountryCode);

        $ciphertext = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt(
            $normalizedIdentifier,
            $associatedData,
            $nonce,
            $this->encryptionKeys[$this->activeEncryptionKeyVersion],
        );

        $blindIndex = $this->createBlindIndexForVersion(
            $this->activeBlindIndexKeyVersion,
            $schemeCode,
            $issuingCountryCode,
            $normalizedIdentifier,
        );

        return new ProtectedTaxIdentifier(
            $ciphertext,
            $nonce,
            $this->activeEncryptionKeyVersion,
            $blindIndex,
            $this->activeBlindIndexKeyVersion,
        );
    }

    /**
     * Dešifruje pouze s odpovídajícím registračním ID, schématem a zemí.
     *
     * @throws RuntimeException Při chybějícím klíči nebo neúspěšném ověření AEAD/HMAC.
     */
    public function reveal(
        ProtectedTaxIdentifier $protected,
        PublicId $registrationId,
        string $schemeCode,
        string $issuingCountryCode,
    ): string {
        $this->assertContext($schemeCode, $issuingCountryCode);

        $encryptionKey = $this->encryptionKeys[$protected->encryptionKeyVersion] ?? null;
        if ($encryptionKey === null) {
            throw new RuntimeException('Chybí šifrovací klíč pro uloženou verzi registrace.');
        }

        $plaintext = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(
            $protected->ciphertext,
            $this->buildAssociatedData($registrationId, $schemeCode, $issuingCountryCode),
            $protected->nonce,
            $encryptionKey,
        );

        if ($plaintext === false) {
            throw new RuntimeException('Ověření šifrovaného daňového identifikátoru selhalo.');
        }

        self::assertNormalizedIdentifier($plaintext);

        $expectedBlindIndex = $this->createBlindIndexForVersion(
            $protected->blindIndexKeyVersion,
            $schemeCode,
            $issuingCountryCode,
            $plaintext,
        );

        if (!hash_equals($expectedBlindIndex, $protected->blindIndex)) {
            throw new RuntimeException('Ověření blind indexu daňového identifikátoru selhalo.');
        }

        return $plaintext;
    }

    /**
     * Vrátí verzi HMAC klíče, kterou budou používat nové zápisy a reindex.
     */
    public function activeBlindIndexKeyVersion(): string
    {
        return $this->activeBlindIndexKeyVersion;
    }

    /**
     * Přepočítá pouze HMAC blind index. Ciphertext, nonce a verze AEAD klíče
     * zůstávají beze změny; plaintext nikdy neopustí tuto kryptografickou vrstvu.
     */
    public function reindexBlindIndex(
        ProtectedTaxIdentifier $protected,
        PublicId $registrationId,
        string $schemeCode,
        string $issuingCountryCode,
    ): ProtectedTaxIdentifier {
        if ($protected->blindIndexKeyVersion === $this->activeBlindIndexKeyVersion) {
            throw new InvalidArgumentException('Blind index již používá aktivní HMAC klíč.');
        }

        $normalizedIdentifier = $this->reveal(
            $protected,
            $registrationId,
            $schemeCode,
            $issuingCountryCode,
        );

        try {
            $newBlindIndex = $this->createBlindIndexForVersion(
                $this->activeBlindIndexKeyVersion,
                $schemeCode,
                $issuingCountryCode,
                $normalizedIdentifier,
            );
        } finally {
            // Zkrátíme dobu, po kterou zůstává plaintext v aplikační paměti.
            sodium_memzero($normalizedIdentifier);
        }

        return new ProtectedTaxIdentifier(
            $protected->ciphertext,
            $protected->nonce,
            $protected->encryptionKeyVersion,
            $newBlindIndex,
            $this->activeBlindIndexKeyVersion,
        );
    }

    /**
     * Vytvoří index aktivní HMAC klíčovou verzí pro transakční kontrolu duplicit.
     */
    public function createBlindIndex(
        string $schemeCode,
        string $issuingCountryCode,
        string $normalizedIdentifier,
    ): string {
        $this->assertContext($schemeCode, $issuingCountryCode);
        self::assertNormalizedIdentifier($normalizedIdentifier);

        return $this->createBlindIndexForVersion(
            $this->activeBlindIndexKeyVersion,
            $schemeCode,
            $issuingCountryCode,
            $normalizedIdentifier,
        );
    }

    /**
     * Vypočítá blind index pro všechny dostupné verze HMAC klíče.
     *
     * Umožňuje odhalit duplicity uložené před rotací klíče, pokud key ring
     * stále obsahuje předchozí verze. Výsledné indexy se nikdy nelogují.
     *
     * @return array<string, string> Verze klíče => binární HMAC-SHA-256.
     */
    public function createBlindIndexes(
        string $schemeCode,
        string $issuingCountryCode,
        string $normalizedIdentifier,
    ): array {
        $this->assertContext($schemeCode, $issuingCountryCode);
        self::assertNormalizedIdentifier($normalizedIdentifier);

        $indexes = [];
        foreach ($this->blindIndexKeys as $version => $_key) {
            $indexes[$version] = $this->createBlindIndexForVersion(
                $version,
                $schemeCode,
                $issuingCountryCode,
                $normalizedIdentifier,
            );
        }

        return $indexes;
    }

    /**
     * @param array<string, string> $keyRing
     */
    private function validateKeyRing(array $keyRing, int $requiredBytes, bool $minimumLength): void
    {
        if ($keyRing === []) {
            throw new InvalidArgumentException('Kryptografický key ring nesmí být prázdný.');
        }

        foreach ($keyRing as $version => $key) {
            if (preg_match('/\A[A-Za-z][A-Za-z0-9_.-]{0,31}\z/', $version) !== 1) {
                throw new InvalidArgumentException('Verze kryptografického klíče nemá platný formát.');
            }

            $keyLength = strlen($key);
            if (($minimumLength && $keyLength < $requiredBytes) || (!$minimumLength && $keyLength !== $requiredBytes)) {
                throw new InvalidArgumentException('Kryptografický klíč nemá požadovanou délku.');
            }
        }
    }

    private function assertContext(string $schemeCode, string $issuingCountryCode): void
    {
        if (preg_match('/\A[A-Z0-9][A-Z0-9_.-]{0,31}\z/', $schemeCode) !== 1) {
            throw new InvalidArgumentException('Kód registračního schématu nemá platný formát.');
        }

        if (preg_match('/\A[A-Z]{2}\z/', $issuingCountryCode) !== 1) {
            throw new InvalidArgumentException('Vydávající země musí být dvoupísmenný ISO kód.');
        }
    }

    private static function assertNormalizedIdentifier(string $identifier): void
    {
        if (
            preg_match('/\A[\x21-\x7E]{1,128}\z/', $identifier) !== 1
            || strtoupper($identifier) !== $identifier
        ) {
            throw new InvalidArgumentException('Identifikátor musí být předem normalizovaný neprázdný ASCII řetězec bez whitespace.');
        }
    }

    private function buildAssociatedData(
        PublicId $registrationId,
        string $schemeCode,
        string $issuingCountryCode,
    ): string {
        return implode("\0", [
            'argomi-tax-registration-aead-v1',
            $registrationId->toString(),
            $schemeCode,
            $issuingCountryCode,
        ]);
    }

    private function createBlindIndexForVersion(
        string $keyVersion,
        string $schemeCode,
        string $issuingCountryCode,
        string $normalizedIdentifier,
    ): string {
        $key = $this->blindIndexKeys[$keyVersion] ?? null;
        if ($key === null) {
            throw new RuntimeException('Chybí HMAC klíč pro uloženou verzi blind indexu.');
        }

        $payload = implode("\0", [
            'argomi-tax-registration-blind-index-v1',
            $schemeCode,
            $issuingCountryCode,
            $normalizedIdentifier,
        ]);

        return hash_hmac('sha256', $payload, $key, true);
    }
}
