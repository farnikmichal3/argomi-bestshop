<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

/**
 * Řízené důvody přístupu k otevřenému daňovému identifikátoru.
 *
 * Záměrně nejde o volný text: audit nesmí přijímat obsah, do kterého by
 * uživatel mohl omylem nebo úmyslně vložit citlivé údaje.
 */
enum TaxIdentifierAccessPurpose: string
{
    case ComplianceReview = 'COMPLIANCE_REVIEW';
    case RegistrationVerification = 'REGISTRATION_VERIFICATION';
    case AuthorityRequest = 'AUTHORITY_REQUEST';
    case DataCorrection = 'DATA_CORRECTION';
}
