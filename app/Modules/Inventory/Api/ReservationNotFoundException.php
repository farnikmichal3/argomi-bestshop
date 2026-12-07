<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Api;

use RuntimeException;

final class ReservationNotFoundException extends RuntimeException
{
    public static function forPublicId(string $publicId): self
    {
        return new self(sprintf('Rezervace %s nebyla nalezena.', $publicId));
    }
}
