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

    public function findActiveMethods(string $locale): array
    {
        if (preg_match('/\\A[a-z]{2}(?:-[A-Z]{2})?\\z/D', $locale) !== 1) {
            throw new UnexpectedValueException('Locale způsobu dopravy není platné.');
        }

        $rows = $this->database->table('shipping_method')
            ->where('is_active', 1)
            ->order('sort_order ASC, id ASC')
            ->fetchAll();

        $methodIds = [];
        foreach ($rows as $row) {
            if (!is_int($row->id) && (!is_string($row->id) || preg_match('/\\A\\d+\\z/', $row->id) !== 1)) {
                throw new UnexpectedValueException('ID způsobu dopravy není platné celé číslo.');
            }

            $methodIds[] = (int) $row->id;
        }

        $namesByMethodId = [];
        if ($methodIds !== []) {
            foreach (
                $this->database->table('shipping_method_translation')
                    ->where('shipping_method_id', $methodIds)
                    ->where('locale', $locale)
                    ->fetchAll() as $translation
            ) {
                if (
                    (!is_int($translation->shipping_method_id)
                        && (!is_string($translation->shipping_method_id)
                            || preg_match('/\\A\\d+\\z/', $translation->shipping_method_id) !== 1))
                    || !is_string($translation->name)
                ) {
                    throw new UnexpectedValueException('Překlad způsobu dopravy obsahuje neplatná data.');
                }

                $namesByMethodId[(int) $translation->shipping_method_id] = $translation->name;
            }
        }

        $methods = [];
        foreach ($rows as $row) {
            if (!is_int($row->id) && (!is_string($row->id) || preg_match('/\A\d+\z/', $row->id) !== 1)) {
                throw new UnexpectedValueException('ID způsobu dopravy není platné celé číslo.');
            }

            if (!is_string($row->code)) {
                throw new UnexpectedValueException('Kód způsobu dopravy není text.');
            }

            $id = (int) $row->id;
            $methods[] = new ShippingMethod($id, $row->code, $namesByMethodId[$id] ?? $row->code);
        }

        return $methods;
    }
}
