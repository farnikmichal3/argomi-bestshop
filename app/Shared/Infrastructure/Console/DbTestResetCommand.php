<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Console;

use Nextras\Migrations\Bridges\SymfonyConsole\BaseCommand;
use Nextras\Migrations\Engine\Runner;
use Nextras\Migrations\IDbal;
use Nextras\Migrations\IConfiguration;
use Nextras\Migrations\IDriver;
use Nextras\Migrations\IPrinter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Resetuje výhradně testovací databázi před každým během automatických testů.
 *
 * Na rozdíl od vývojového resetu nevyžaduje interaktivní potvrzení:
 * identita databáze i účtu je pevně omezena a příkaz je dostupný jen
 * přes samostatnou testovací konzoli.
 */
#[AsCommand(
    name: 'db:test-reset',
    description: 'Bezpečně obnoví výhradně testovací databázi a znovu spustí migrace',
)]
final class DbTestResetCommand extends BaseCommand
{
    private const DATABASE_NAME = 'argomi_bestshop_test';

    private const ALLOWED_DATABASE_USERS = [
        'argomi_test_migrator@localhost',
        'argomi_test_migrator@127.0.0.1',
    ];

    private const CI_DATABASE_USER = 'argomi_test_migrator@%';

    public function __construct(
        IDriver $driver,
        IConfiguration $config,
        private readonly IDbal $dbal,
        IPrinter $printer,
        private readonly DbResetEnvironmentPolicy $environmentPolicy,
    ) {
        parent::__construct($driver, $config, $printer);
    }

    protected function configure(): void
    {
        $this->setHelp(
            'Destruktivní příkaz dostupný pouze v prostředí testing a pro databázi '
            . 'argomi_bestshop_test. Odstraní její tabulky a pohledy a znovu provede všechny migrace.',
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if (!$this->environmentPolicy->isTestingAllowed()) {
            $io->error('Reset odmítnut. Testovací reset vyžaduje app.environment=testing.');

            return Command::FAILURE;
        }

        $identity = $this->dbal->query(
            'SELECT DATABASE() AS database_name, CURRENT_USER() AS database_user',
        )[0] ?? [];

        $databaseName = $identity['database_name'] ?? null;
        $databaseUser = $identity['database_user'] ?? null;
        $allowedUser = in_array($databaseUser, self::ALLOWED_DATABASE_USERS, true)
            || (getenv('GITHUB_ACTIONS') === 'true' && $databaseUser === self::CI_DATABASE_USER);

        if ($databaseName !== self::DATABASE_NAME || !$allowedUser) {
            $io->error(
                'Reset odmítnut. Příkaz smí pracovat pouze s argomi_bestshop_test '
                . 'a vyhrazeným lokálním nebo CI migračním účtem.',
            );

            return Command::FAILURE;
        }

        $objects = $this->dbal->query(
            "SELECT TABLE_NAME AS table_name, TABLE_TYPE AS table_type
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
            ORDER BY CASE WHEN TABLE_TYPE = 'VIEW' THEN 0 ELSE 1 END, TABLE_NAME",
        );

        // Nejdříve ověříme všechna metadata. Nečekaný objekt zastaví reset
        // ještě před odstraněním prvního objektu.
        $validatedObjects = [];

        foreach ($objects as $object) {
            $tableName = $object['table_name'] ?? null;
            $tableType = $object['table_type'] ?? null;

            if (
                !is_string($tableName)
                || $tableName === ''
                || !is_string($tableType)
                || !in_array($tableType, ['BASE TABLE', 'VIEW'], true)
            ) {
                $io->error('Reset odmítnut. Databáze vrátila neočekávaná nebo neúplná metadata objektu.');

                return Command::FAILURE;
            }

            $validatedObjects[] = [
                'identifier' => $this->dbal->escapeIdentifier($tableName),
                'type' => $tableType,
            ];
        }

        $io->section('Obnovuji izolovanou testovací databázi');
        $this->dbal->exec('SET FOREIGN_KEY_CHECKS = 0');

        try {
            foreach ($validatedObjects as $object) {
                $identifier = $object['identifier'];
                $statement = $object['type'] === 'VIEW'
                    ? "DROP VIEW IF EXISTS $identifier"
                    : "DROP TABLE IF EXISTS $identifier";

                $this->dbal->exec($statement);
            }
        } finally {
            $this->dbal->exec('SET FOREIGN_KEY_CHECKS = 1');
        }

        $io->success(sprintf('Testovací databáze vyčištěna. Odstraněno objektů: %d.', count($objects)));
        $io->section('Spouštím všechny databázové migrace');

        return $this->runMigrations(Runner::MODE_CONTINUE, $this->config);
    }
}
