<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

/**
 * Výjimečný přístup k otevřenému identifikátoru daňové registrace.
 *
 * Implementace musí odvodit aktéra z aktuální autentizované identity,
 * ověřit zvláštní oprávnění a zapsat auditní událost před vrácením hodnoty.
 */
interface TaxRegistrationIdentifierReader
{
    /**
     * Vrátí normalizovaný identifikátor pouze po úspěšném auditovaném přístupu.
     *
     * @throws \RuntimeException Při chybějícím oprávnění, záznamu nebo integritě.
     */
    public function reveal(
        string $registrationPublicId,
        TaxIdentifierAccessPurpose $purpose,
    ): string;
}
