--TEST--
DbTestResetCommand refuses the development database before dropping any object
--FILE--
<?php

use App\Shared\Infrastructure\Console\DbResetEnvironmentPolicy;
use App\Shared\Infrastructure\Console\DbTestResetCommand;
use Nextras\Migrations\Entities\Migration;
use Nextras\Migrations\IDbal;
use Nextras\Migrations\IConfiguration;
use Nextras\Migrations\IDriver;
use Nextras\Migrations\Printers\Console;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

/** @var list<string> $queries */
$queries = [];
/** @var list<string> $statements */
$statements = [];

$dbal = new class($queries, $statements) implements IDbal {
    /** @var list<string> */
    public array $queries = [];

    /** @var list<string> */
    public array $statements = [];

    /**
     * @param list<string> $queries
     * @param list<string> $statements
     */
    public function __construct(array &$queries, array &$statements)
    {
        $this->queries =& $queries;
        $this->statements =& $statements;
    }

    public function query(string $sql): array
    {
        $this->queries[] = $sql;

        return [[
            'database_name' => 'argomi_bestshop',
            'database_user' => 'argomi_test_migrator@localhost',
        ]];
    }

    public function exec(string $sql): int
    {
        $this->statements[] = $sql;

        return 0;
    }

    public function escapeString(string $value): string { return $value; }
    public function escapeInt(int $value): string { return (string) $value; }
    public function escapeBool(bool $value): string { return $value ? '1' : '0'; }
    public function escapeDateTime(DateTimeInterface $value): string { return $value->format('Y-m-d H:i:s'); }
    public function escapeIdentifier(string $value): string { return sprintf('`%s`', $value); }
};

/** @var IDriver $driver */
$driver = new class implements IDriver {
    public function setupConnection(): void {}
    public function emptyDatabase(): void {}
    public function loadFile(string $path): int { return 0; }
    public function beginTransaction(): void {}
    public function commitTransaction(): void {}
    public function rollbackTransaction(): void {}
    public function lock(): void {}
    public function unlock(): void {}
    public function createTable(): void {}
    public function dropTable(): void {}
    public function insertMigration(Migration $migration): void {}
    public function markMigrationAsReady(Migration $migration): void {}
    public function getAllMigrations(): array { return []; }
    public function getInitTableSource(): string { return ''; }
    public function getInitMigrationsSource(array $files): string { return ''; }
};

/** @var IConfiguration $configuration */
$configuration = new class implements IConfiguration {
    public function getGroups(): array { return []; }
    public function getExtensionHandlers(): array { return []; }
};

$command = new DbTestResetCommand(
    $driver,
    $configuration,
    $dbal,
    new Console(),
    new DbResetEnvironmentPolicy('testing'),
);

$tester = new CommandTester($command);
$exitCode = $tester->execute([]);

Assert::same(Command::FAILURE, $exitCode);
Assert::same(1, count($queries));
Assert::same([], $statements);
Assert::contains('Reset odmítnut', $tester->getDisplay());

echo "OK\n";
?>
--EXPECT--
OK
