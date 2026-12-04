<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

use RuntimeException;

/**
 * Veřejná API reprezentace konfliktu při vytváření nebo úpravě daňového konceptu.
 */
final class TaxProfileDraftConflictException extends RuntimeException
{
}
