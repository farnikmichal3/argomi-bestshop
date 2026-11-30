--TEST--
TaxFacade delegates the public tax-class options query to the narrow reader contract
--FILE--
<?php

use App\Modules\Tax\Api\Dto\TaxClassOption;
use App\Modules\Tax\Api\TaxClassOptionReader;
use App\Modules\Tax\Api\TaxFacade;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$options = [
    new TaxClassOption(1, 'standard', 'Standardní'),
    new TaxClassOption(2, 'reduced', 'Snížená'),
];

$reader = new class($options) implements TaxClassOptionReader {
    /** @param list<TaxClassOption> $options */
    public function __construct(private array $options) {}

    public function findOptions(): array
    {
        return $this->options;
    }
};

$facade = new TaxFacade($reader);

Assert::same($options, $facade->findTaxClassOptions());

echo "OK\n";
?>
--EXPECT--
OK
