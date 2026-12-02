<?php

declare(strict_types=1);

namespace App\Command;

use App\Lsp\File\File;
use App\Lsp\File\FileRepository;
use App\Lsp\Project\AnalyzeProject;
use App\Lsp\Project\ProjectAnalyzer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(name: 'lsp:projects:analyze', description: 'Dispatch analysis of LMMS project and preset uploads')]
final class AnalyzeLspProjectsCommand extends Command
{
    public function __construct(
        private readonly FileRepository $files,
        private readonly ProjectAnalyzer $analyzer,
        private readonly MessageBusInterface $bus,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('force', 'f', InputOption::VALUE_NONE, 'Also redo up-to-date analyses');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $force = (bool) $input->getOption('force');

        $files = $force ? $this->files->findAll() : $this->files->findWithStaleProjectAnalysis();
        $projects = array_filter($files, fn (File $file) => $this->analyzer->supports($file->getFilename()));

        foreach ($io->progressIterate($projects) as $file) {
            $this->bus->dispatch(new AnalyzeProject($file->getId(), $force));
        }

        $io->success(sprintf('Dispatched %d analyses.', count($projects)));

        return Command::SUCCESS;
    }
}
