<?php

declare(strict_types=1);

namespace App\Modules\Tax\Domain;

use RuntimeException;

/** Konflikt identity/verze nebo pokus změnit publikovaný či neexistující koncept. */
final class TaxProfileDraftConflict extends RuntimeException
{
    public static function profileAlreadyExists(): self
    {
        return new self('Daňový profil s tímto kódem již na zvoleném trhu existuje.');
    }

    public static function scenarioAlreadyExists(): self
    {
        return new self('Pro tento trh již existuje profil daného scénáře.');
    }

    public static function profileNotFound(): self
    {
        return new self('Daňový profil nebyl na zvoleném trhu nalezen.');
    }

    public static function draftNotFound(): self
    {
        return new self('Upravitelný koncept daňového profilu nebyl nalezen.');
    }

    public static function concurrentChange(): self
    {
        return new self('Koncept byl mezitím změněn. Obnovte přehled a opakujte operaci.');
    }
}
