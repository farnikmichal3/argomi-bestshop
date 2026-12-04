<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Security;

use InvalidArgumentException;

/**
 * Neměnný key ring. Obsahuje pouze binární klíče a jejich neprůhledné verze.
 * Nikdy jej nepředávej do logů ani běžných diagnostických výstupů.
 */
final readonly class TaxRegistrationKeyRing
{
    /**
     * @param array<string, string> $encryptionKeys
     * @param array<string, string> $blindIndexKeys
     */
    public function __construct(
        public array $encryptionKeys,
        public string $activeEncryptionKeyVersion,
        public array $blindIndexKeys,
        public string $activeBlindIndexKeyVersion,
    ) {
        self::assertKeyRing($encryptionKeys, 32, false);
        self::assertKeyRing($blindIndexKeys, 32, true);

        if (!isset($encryptionKeys[$activeEncryptionKeyVersion])) {
            throw new InvalidArgumentException('Aktivní verze šifrovacího klíče není v key ringu.');
        }

        if (!isset($blindIndexKeys[$activeBlindIndexKeyVersion])) {
            throw new InvalidArgumentException('Aktivní verze HMAC klíče není v key ringu.');
        }
    }

    /**
     * @param array<string, string> $keys
     */
    private static function assertKeyRing(array $keys, int $minimumLength, bool $allowLonger): void
    {
        if ($keys === []) {
            throw new InvalidArgumentException('Key ring nesmí být prázdný.');
        }

        foreach ($keys as $version => $key) {
            if (
                !is_string($version)
                || preg_match('/\A[A-Za-z][A-Za-z0-9_.-]{0,31}\z/', $version) !== 1
                || strlen($key) < $minimumLength
                || (!$allowLonger && strlen($key) !== $minimumLength)
            ) {
                throw new InvalidArgumentException('Key ring obsahuje neplatnou verzi nebo délku klíče.');
            }
        }
    }
}
