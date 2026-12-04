<?php

declare(strict_types=1);

namespace App\Modules\Tax\Domain;

use RuntimeException;

/** Publikační konflikt nebo validační blokace; nikdy neobsahuje citlivé údaje. */
final class TaxProfilePublicationConflict extends RuntimeException
{
    /** @param list<string> $blockingIssues */
    public function __construct(
        string $message,
        public readonly array $blockingIssues = [],
    ) {
        parent::__construct($message);
    }

    /** @param list<string> $blockingIssues */
    public static function validationBlocked(array $blockingIssues): self
    {
        return new self('Daňový profil nelze publikovat, protože neprošel validační branou.', $blockingIssues);
    }

    public static function draftNotFound(): self
    {
        return new self('Publikovat lze pouze existující koncept daňového profilu.');
    }

    public static function administratorNotAuthorized(): self
    {
        return new self('Publikaci může potvrdit pouze aktivní administrátor s oprávněním admin.');
    }

    public static function concurrentPublication(): self
    {
        return new self('Koncept byl mezitím publikován nebo změněn. Obnovte přehled.');
    }
}
