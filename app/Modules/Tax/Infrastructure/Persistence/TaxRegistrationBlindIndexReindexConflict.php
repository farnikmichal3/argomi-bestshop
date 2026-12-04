<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Persistence;

use RuntimeException;

/**
 * Interní signál optimistického konfliktu při souběžném reindexu.
 *
 * Výjimka způsobí rollback právě vloženého auditního záznamu.
 */
final class TaxRegistrationBlindIndexReindexConflict extends RuntimeException
{
}
