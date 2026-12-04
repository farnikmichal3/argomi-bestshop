<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Console;

use App\Modules\Tax\Infrastructure\Persistence\TaxRegistrationBlindIndexReindexCollision;
use App\Modules\Tax\Infrastructure\Persistence\TaxRegistrationBlindIndexReindexService;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;

#[AsCommand(
    name: 'tax:registration:reindex-blind-index',
    description: 'Bezpečně přepočítá dávku HMAC blind indexů daňových registrací',
)]
final class TaxRegistrationBlindIndexReindexCommand extends Command
{
    public function __construct(
        private readonly TaxRegistrationBlindIndexReindexService $reindexService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'limit',
            null,
            InputOption::VALUE_REQUIRED,
            'Maximální počet registrací v dávce (1 až 500)',
            '100',
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $limit = filter_var($input->getOption('limit'), FILTER_VALIDATE_INT);

        if (!is_int($limit) || $limit < 1 || $limit > 500) {
            $io->error('Limit dávky musí být celé číslo v rozsahu 1 až 500.');

            return Command::FAILURE;
        }

        try {
            $processed = $this->reindexService->reindexBatch($limit);
            $remaining = $this->reindexService->countPending();
        } catch (TaxRegistrationBlindIndexReindexCollision) {
            $io->error('Reindex byl zastaven: nová HMAC verze odhalila duplicitní registraci. Konfliktní řádek nebyl změněn.');

            return Command::FAILURE;
        } catch (InvalidArgumentException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        } catch (Throwable) {
            // Výjimky databáze ani kryptografie nevypisujeme; mohly by
            // obsahovat binární hodnoty nebo interní diagnostické údaje.
            $io->error('Reindex byl bezpečně zastaven. Zkontroluj provozní log bez vypisování citlivých hodnot.');

            return Command::FAILURE;
        }

        $io->success(sprintf(
            'V této dávce převedeno registrací: %d. Zbývá registrací se starou HMAC verzí: %d.',
            $processed,
            $remaining,
        ));

        return Command::SUCCESS;
    }
}
