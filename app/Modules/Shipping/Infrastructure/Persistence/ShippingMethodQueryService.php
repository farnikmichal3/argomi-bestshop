<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Infrastructure\Persistence;

use App\Modules\Shipping\Api\Dto\ShippingMethod;
use App\Modules\Shipping\Api\ShippingMethodReader;
use Nette\Database\Explorer;
use UnexpectedValueException;

/** Načítá aktivní způsoby dopravy přes Nette Database Explorer. */
final readonly class ShippingMethodQueryService implements ShippingMethodReader
{
    public function __construct(private Explorer $database) {}

    public function findActiveMethods(): array
    {
        $methods = [];
        foreach (
            $this->database->table('shipping_method')
                ->where('is_active', 1)
                ->order('sort_order ASC, id ASC')
                ->fetchAll() as $row
        ) {
            if (!is_int($row->id) && (!is_string($row->id) || preg_match('/\A\d+\z/', $row->id) !== 1)) {
                throw new UnexpectedValueException('ID způsobu dopravy není platné celé číslo.');
            }

            if (!is_string($row->code)) {
                throw new UnexpectedValueException('Kód způsobu dopravy není text.');
            }

            $methods[] = new ShippingMethod((int) $row->id, $row->code);
        }

        return $methods;
    }
}
