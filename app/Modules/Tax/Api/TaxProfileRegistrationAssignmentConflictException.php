<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

use RuntimeException;

/** Veřejná chyba při správě přiřazení registrace ke konceptu. */
final class TaxProfileRegistrationAssignmentConflictException extends RuntimeException
{
}
