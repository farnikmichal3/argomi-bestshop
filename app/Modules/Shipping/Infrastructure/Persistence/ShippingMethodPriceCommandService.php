<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Infrastructure\Persistence;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Market\Api\MarketContextReader;
use App\Modules\Shipping\Api\Dto\ShippingMethodPrice;
use App\Modules\Shipping\Api\ShippingMethodPriceWriter;
use App\Modules\Shipping\Api\ShippingMethodUnavailableException;
use App\Modules\Shipping\Application\ShippingPermissionResolver;
use App\Shared\Application\Transaction\Transaction;
use App\Shared\Domain\Money\Money;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;
use Nette\Database\Explorer;
use UnexpectedValueException;

/**
 * Atomicky ukládá aktuální cenu dopravy a její neměnnou historii.
 *
 * Zápis vyžaduje aktivního administrátora s rolí admin nebo shipping_manager.
 * Trh a měna se ověřují přes veřejné Market API.
 */
final readonly class ShippingMethodPriceCommandService implements ShippingMethodPriceWriter
{
    public function __construct(
        private Explorer $database,
        private Transaction $transaction,
        private MarketContextReader $marketContextReader,
        private ShippingPermissionResolver $permissionResolver,
    ) {}

    public function saveMethodPrice(
        int $shippingMethodId,
        MarketContext $marketContext,
        int $amountMinor,
        bool $taxIncluded,
        ?int $freeFromMinor,
        int $adminUserId,
        ?string $note = null,
    ): ShippingMethodPrice {
        if ($shippingMethodId < 1 || $amountMinor < 0 || ($freeFromMinor !== null && $freeFromMinor < 0)) {
            throw new InvalidArgumentException('ID dopravy a peněžní částky musí být nezáporné; ID musí být kladné.');
        }

        $note = $this->validateNote($note);

        return $this->transaction->run(function () use (
            $shippingMethodId,
            $marketContext,
            $amountMinor,
            $taxIncluded,
            $freeFromMinor,
            $adminUserId,
            $note,
        ): ShippingMethodPrice {
            $this->validateContext($marketContext);
            $this->assertCanManage($adminUserId);

            $method = $this->database->table('shipping_method')
                ->where('id', $shippingMethodId)
                ->fetch();

            if ($method === null || !$this->readBoolean($method->is_active, 'shipping_method.is_active')) {
                throw new ShippingMethodUnavailableException();
            }

            $criteria = [
                'shipping_method_id' => $shippingMethodId,
                'sales_market_id' => $marketContext->marketId,
                'currency' => $marketContext->currency->code,
            ];
            $row = $this->database->table('shipping_method_price')->where($criteria)->fetch();

            if ($row !== null) {
                if (
                    $this->readInteger($row->amount_minor, 'shipping_method_price.amount_minor') === $amountMinor
                    && $this->readBoolean($row->tax_included, 'shipping_method_price.tax_included') === $taxIncluded
                    && $this->readNullableInteger($row->free_from_minor, 'shipping_method_price.free_from_minor') === $freeFromMinor
                ) {
                    return new ShippingMethodPrice(
                        $shippingMethodId,
                        $this->readString($method->code, 'shipping_method.code'),
                        $marketContext->marketId,
                        new Money($amountMinor, $marketContext->currency),
                        $taxIncluded,
                        $freeFromMinor === null ? null : new Money($freeFromMinor, $marketContext->currency),
                    );
                }

                $row->update([
                    'amount_minor' => $amountMinor,
                    'tax_included' => $taxIncluded,
                    'free_from_minor' => $freeFromMinor,
                ]);
            } else {
                $this->database->table('shipping_method_price')->insert([
                    'shipping_method_id' => $shippingMethodId,
                    'sales_market_id' => $marketContext->marketId,
                    'currency' => $marketContext->currency->code,
                    'amount_minor' => $amountMinor,
                    'tax_included' => $taxIncluded,
                    'free_from_minor' => $freeFromMinor,
                ]);
            }

            $this->database->table('shipping_method_price_history')->insert([
                'shipping_method_id' => $shippingMethodId,
                'sales_market_id' => $marketContext->marketId,
                'currency' => $marketContext->currency->code,
                'amount_minor' => $amountMinor,
                'tax_included' => $taxIncluded,
                'free_from_minor' => $freeFromMinor,
                'effective_at' => $this->nextEffectiveAt($criteria),
                'change_source' => 'manual',
                'note' => $note,
                'admin_user_id' => $adminUserId,
            ]);

            return new ShippingMethodPrice(
                $shippingMethodId,
                $this->readString($method->code, 'shipping_method.code'),
                $marketContext->marketId,
                new Money($amountMinor, $marketContext->currency),
                $taxIncluded,
                $freeFromMinor === null ? null : new Money($freeFromMinor, $marketContext->currency),
            );
        });
    }

    private function validateContext(MarketContext $context): void
    {
        $resolved = $this->marketContextReader->resolve($context->marketCode, $context->currency);
        if (
            $resolved->marketId !== $context->marketId
            || $resolved->countryCode !== $context->countryCode
            || $resolved->defaultLocale !== $context->defaultLocale
        ) {
            throw new InvalidArgumentException('Předaný tržní kontext neodpovídá aktuální konfiguraci trhu.');
        }
    }

    private function assertCanManage(int $adminUserId): void
    {
        if (
            $adminUserId < 1
            || $this->database->table('admin_user')->where('id', $adminUserId)->where('status', 'active')->fetch() === null
        ) {
            throw new InvalidArgumentException('Aktivní administrátor nebyl ověřen.');
        }

        $roles = [];
        foreach ($this->database->table('admin_user_role')->where('admin_user_id', $adminUserId)->fetchAll() as $assignment) {
            $role = $this->database->table('admin_role')->where('id', $assignment->admin_role_id)->fetch();
            if ($role !== null && is_string($role->code)) {
                $roles[] = $role->code;
            }
        }

        if (!$this->permissionResolver->canManage(true, $roles)) {
            throw new InvalidArgumentException('Administrátor nemá oprávnění spravovat ceny dopravy.');
        }
    }

    /** @param array<string, int|string> $criteria */
    private function nextEffectiveAt(array $criteria): string
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $latest = $this->database->table('shipping_method_price_history')
            ->where($criteria)
            ->order('effective_at DESC')
            ->limit(1)
            ->fetch();

        if ($latest !== null) {
            $value = $latest->effective_at;
            if ($value instanceof DateTimeInterface) {
                $latestAt = DateTimeImmutable::createFromInterface($value);
            } elseif (is_string($value)) {
                $latestAt = new DateTimeImmutable($value, new DateTimeZone('UTC'));
            } else {
                throw new UnexpectedValueException('Historie ceny dopravy obsahuje neplatný čas změny.');
            }

            if ($now <= $latestAt) {
                $now = $latestAt->modify('+1 microsecond');
            }
        }

        return $now->format('Y-m-d H:i:s.u');
    }

    private function validateNote(?string $note): ?string
    {
        if ($note === null) {
            return null;
        }

        $note = trim($note);
        if ($note === '' || mb_strlen($note) > 500) {
            throw new InvalidArgumentException('Poznámka ke změně musí mít 1 až 500 znaků.');
        }

        return $note;
    }

    private function readString(mixed $value, string $field): string
    {
        if (!is_string($value) || $value === '') {
            throw new UnexpectedValueException(sprintf('Databázové pole %s neobsahuje neprázdný text.', $field));
        }

        return $value;
    }

    private function readInteger(mixed $value, string $field): int
    {
        if (is_int($value)) {
            return $value;
        }

        if (!is_string($value) || preg_match('/\A-?\d+\z/', $value) !== 1) {
            throw new UnexpectedValueException(sprintf('Databázové pole %s neobsahuje celočíselnou hodnotu.', $field));
        }

        $parsed = filter_var($value, FILTER_VALIDATE_INT);
        if (!is_int($parsed)) {
            throw new UnexpectedValueException(sprintf('Databázové pole %s je mimo celočíselný rozsah.', $field));
        }

        return $parsed;
    }

    private function readNullableInteger(mixed $value, string $field): ?int
    {
        return $value === null ? null : $this->readInteger($value, $field);
    }

    private function readBoolean(mixed $value, string $field): bool
    {
        if ($value === true || $value === 1 || $value === '1') {
            return true;
        }

        if ($value === false || $value === 0 || $value === '0') {
            return false;
        }

        throw new UnexpectedValueException(sprintf('Databázové pole %s neobsahuje boolean.', $field));
    }
}
