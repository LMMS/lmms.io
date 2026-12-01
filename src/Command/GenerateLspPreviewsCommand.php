<?php

declare(strict_types=1);

namespace App\Command;

use App\Lsp\File\FileRepository;
use App\Lsp\Preview\Image\GenerateImagePreview;
use App\Lsp\Preview\Image\ImagePreviewGenerator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(name: 'lsp:previews:generate', description: 'Dispatch web preview generation for image uploads')]
final class GenerateLspPreviewsCommand extends Command
{
    public function __construct(
        private readonly FileRepository $files,
        private readonly ImagePreviewGenerator $previews,
        private readonly MessageBusInterface $bus,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('force', 'f', InputOption::VALUE_NONE, 'Also redo existing previews');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $force = (bool) $input->getOption('force');

        $files = $force ? $this->files->findAll() : $this->files->findWithoutImagePreview();
        $images = array_filter($files, $this->previews->supports(...));

        foreach ($io->progressIterate($images) as $file) {
            $this->bus->dispatch(new GenerateImagePreview($file->getId(), $force));
        }

        $io->success(sprintf('Dispatched %d previews.', count($images)));

        return Command::SUCCESS;
    }
}
