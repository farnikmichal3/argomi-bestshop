--TEST--
Inventory serializes concurrent reservations for the last available unit across independent database connections
--FILE--
<?php

use App\Bootstrap;
use App\Modules\Inventory\Api\InsufficientStockException;
use App\Modules\Inventory\Api\InventoryFacade;
use App\Shared\Domain\Quantity\Quantity;
use Nette\Database\Explorer;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$facade = $integration->container->getByType(InventoryFacade::class);
$databaseA = $integration->database;
$connectionA = $databaseA->getConnection()->getPdo();

$containerB = (new Bootstrap('local.testing.neon'))->bootWebApplication();
$databaseB = $containerB->getByType(Explorer::class);
$facadeB = $containerB->getByType(InventoryFacade::class);
$connectionB = $databaseB->getConnection()->getPdo();

Assert::notSame($connectionA, $connectionB, 'Test musí používat dvě nezávislá PDO spojení.');
$connectionB->exec('SET SESSION innodb_lock_wait_timeout = 1');

$variantId = 1;
$stockBefore = $databaseA->table('stock_item')->where('product_variant_id', $variantId)->fetch();
Assert::notNull($stockBefore);
Assert::same(0, $databaseA->table('stock_reservation')
    ->where('product_variant_id', $variantId)
    ->where('status', 'active')
    ->count('*'));

$originalOnHand = Quantity::fromDecimal((string) $stockBefore->quantity_on_hand);
$originalReserved = Quantity::fromDecimal((string) $stockBefore->quantity_reserved);
Assert::same('0.000', $originalReserved->toDecimalString());

$expiresAt = new DateTimeImmutable('+1 hour', new DateTimeZone('UTC'));
$firstPublicId = null;
$secondPublicId = null;
$retryPublicId = null;
$firstTransactionCommitted = false;

$connectionA->beginTransaction();

try {
    $databaseA->table('stock_item')
        ->where('product_variant_id', $variantId)
        ->update([
            'quantity_on_hand' => '1.000',
            'quantity_reserved' => '0.000',
        ]);

    $firstReservation = $facade->createReservation(
        $variantId,
        Quantity::fromInteger(1),
        $expiresAt,
    );
    $firstPublicId = $firstReservation->publicId;

    $lockWaitTimedOut = false;

    try {
        $secondReservation = $facadeB->createReservation(
            $variantId,
            Quantity::fromInteger(1),
            $expiresAt,
        );
        $secondPublicId = $secondReservation->publicId;
    } catch (Throwable $exception) {
        $cause = $exception;
        while ($cause !== null) {
            if (
                $cause instanceof PDOException
                && is_array($cause->errorInfo)
                && (int) ($cause->errorInfo[1] ?? 0) === 1205
            ) {
                $lockWaitTimedOut = true;
                break;
            }

            $cause = $cause->getPrevious();
        }
    }

    Assert::true($lockWaitTimedOut, 'Druhé spojení musí čekat na zámek prvního spojení a skončit timeoutem.');

    $connectionA->commit();
    $firstTransactionCommitted = true;

    try {
        $retryReservation = $facadeB->createReservation(
            $variantId,
            Quantity::fromInteger(1),
            $expiresAt,
        );
        $retryPublicId = $retryReservation->publicId;
    } catch (InsufficientStockException) {
        // Po potvrzení první rezervace už druhá nesmí získat žádné množství.
    }

    Assert::same(null, $retryPublicId, 'Druhá objednávka nesmí rezervovat již obsazený poslední kus.');

    Assert::same('1.000', Quantity::fromDecimal((string) $databaseB->table('stock_item')
        ->where('product_variant_id', $variantId)->fetch()->quantity_reserved)->toDecimalString());
    Assert::same(1, $databaseB->table('stock_reservation')
        ->where('product_variant_id', $variantId)
        ->where('status', 'active')
        ->count('*'));
} finally {
    if ($connectionA->inTransaction()) {
        $connectionA->rollBack();
    }

    if ($firstTransactionCommitted || $secondPublicId !== null || $retryPublicId !== null) {
        $connectionB->beginTransaction();

        try {
            if ($firstPublicId !== null) {
                $databaseB->table('stock_reservation')->where('public_id', $firstPublicId)->delete();
            }

            if ($secondPublicId !== null) {
                $databaseB->table('stock_reservation')->where('public_id', $secondPublicId)->delete();
            }

            if ($retryPublicId !== null) {
                $databaseB->table('stock_reservation')->where('public_id', $retryPublicId)->delete();
            }

            $databaseB->table('stock_item')
                ->where('product_variant_id', $variantId)
                ->update([
                    'quantity_on_hand' => $originalOnHand->toDecimalString(),
                    'quantity_reserved' => $originalReserved->toDecimalString(),
                ]);

            $connectionB->commit();
        } catch (Throwable $exception) {
            if ($connectionB->inTransaction()) {
                $connectionB->rollBack();
            }

            throw $exception;
        }
    }
}

echo "OK\n";
?>
--EXPECT--
OK
