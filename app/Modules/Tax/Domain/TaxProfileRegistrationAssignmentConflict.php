<?php

declare(strict_types=1);

namespace App\Modules\Tax\Domain;

use DomainException;

/** Konflikt přiřazení registrace ke konceptu daňového profilu. */
final class TaxProfileRegistrationAssignmentConflict extends DomainException
{
    public static function profileNotFound(): self
    {
        return new self('Daňový profil nebyl na zvoleném trhu nalezen.');
    }

    public static function draftNotFound(): self
    {
        return new self('Upravitelný koncept daňového profilu nebyl nalezen.');
    }

    public static function registrationNotFound(): self
    {
        return new self('Daňová registrace nebyla nalezena.');
    }

    public static function assignmentAlreadyExists(): self
    {
        return new self('Tato registrace je již ke konceptu přiřazena pro zvolený účel.');
    }

    public static function assignmentNotFound(): self
    {
        return new self('Požadované přiřazení registrace nebylo nalezeno.');
    }
}
