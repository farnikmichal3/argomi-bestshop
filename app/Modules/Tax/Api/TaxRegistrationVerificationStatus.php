<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

/** Bezpečný veřejný stav registrace; technická nedostupnost ověření není REJECTED. */
enum TaxRegistrationVerificationStatus: string
{
    case Pending = 'PENDING';
    case Verified = 'VERIFIED';
    case Rejected = 'REJECTED';
    case Suspended = 'SUSPENDED';
}
