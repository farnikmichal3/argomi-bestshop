<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Security;

use InvalidArgumentException;

/**
 * Zašifrovaný identifikátor registrace bez plaintext hodnoty.
 *
 * Binární hodnoty se ukládají do binárních sloupců; nikdy je nelogovat.
 */
final readonly class ProtectedTaxIdentifier
{
    public function __construct(
        public string $ciphertext,
        public string $nonce,
        public string $encryptionKeyVersion,
        public string $blindIndex,
        public string $blindIndexKeyVersion,
    ) {
        if (strlen($ciphertext) < 17 || strlen($ciphertext) > 144) {
            throw new InvalidArgumentException('Šifrovaný identifikátor nemá platnou délku pro rozsah 1–128 bajtů plaintextu.');
        }

        if (strlen($nonce) !== 24) {
            throw new InvalidArgumentException('Nonce XChaCha20-Poly1305 musí mít 24 bajtů.');
        }

        if (strlen($blindIndex) !== 32) {
            throw new InvalidArgumentException('HMAC-SHA-256 blind index musí mít 32 bajtů.');
        }

        foreach ([$encryptionKeyVersion, $blindIndexKeyVersion] as $version) {
            if (preg_match('/\A[A-Za-z][A-Za-z0-9_.-]{0,31}\z/', $version) !== 1) {
                throw new InvalidArgumentException('Verze kryptografického klíče nemá platný formát.');
            }
        }
    }
}
