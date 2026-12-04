<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Persistence;

use RuntimeException;

/**
 * Bezpečná chyba při kolizi unikátního indexu po přepočtu.
 *
 * Neobsahuje původní databázovou výjimku ani binární index.
 */
final class TaxRegistrationBlindIndexReindexCollision extends RuntimeException
{
}
