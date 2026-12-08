--TEST--
Stock movement service requires and forwards an explicit administrator actor
--FILE--
<?php

use App\Modules\Inventory\Api\Dto\StockMovementReason;
use App\Modules\Inventory\Api\InvalidStockMovementException;
use App\Modules\Inventory\Application\StockMovementRepository;
use App\Modules\Inventory\Application\StockMovementService;
use App\Shared\Application\Transaction\Transaction;
use App\Shared\Domain\Quantity\Quantity;
use Tester\Assert;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$repository = new class implements StockMovementRepository {
    public ?int $recordedAdminId = null;

    public function record(
        int $variantId,
        Quantity $delta,
        StockMovementReason $reason,
        int $adminUserId,
        ?string $note,
    ): void {
        $this->recordedAdminId = $adminUserId;
    }

    public function setLowStockThreshold(int $variantId, Quantity $threshold): void
    {
    }
};

$transaction = new class implements Transaction {
    public function run(callable $operation): mixed
    {
        return $operation();
    }
};

$service = new StockMovementService($repository, $transaction);
$service->record(1, Quantity::fromDecimal('1.000'), StockMovementReason::Receipt, 42, null);
Assert::same(42, $repository->recordedAdminId);

Assert::exception(
    static fn () => $service->record(1, Quantity::fromDecimal('1.000'), StockMovementReason::Receipt, 0, null),
    InvalidStockMovementException::class,
);

echo "OK\n";
?>
--EXPECT--
OK
