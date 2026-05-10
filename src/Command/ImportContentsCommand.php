<?php

namespace App\Command;

use App\Service\ProviderImportService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:import-contents',
    description: 'Imports content data from JSON and XML providers.'
)]
class ImportContentsCommand extends Command
{
    public function __construct(
        private ProviderImportService $providerImportService
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->providerImportService->import();

        $output->writeln('Content import completed successfully.');

        return Command::SUCCESS;
    }
}