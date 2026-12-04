<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Security;

/**
 * Vytváří kryptografický protector z key ringu načteného mimo aplikaci.
 *
 * Factory se volá až při skutečném použití ochrany registrací; samotné
 * sestavení kontejneru proto nevyžaduje, aby byly daňové klíče již nastavené.
 */
final readonly class TaxRegistrationIdentifierProtectorFactory
{
    public function __construct(
        private TaxRegistrationKeyProvider $keyProvider,
    ) {}

    public function create(): TaxRegistrationIdentifierProtector
    {
        $keyRing = $this->keyProvider->getKeyRing();

        return new TaxRegistrationIdentifierProtector(
            $keyRing->encryptionKeys,
            $keyRing->activeEncryptionKeyVersion,
            $keyRing->blindIndexKeys,
            $keyRing->activeBlindIndexKeyVersion,
        );
    }
}
