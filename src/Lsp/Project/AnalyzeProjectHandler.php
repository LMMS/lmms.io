<?php

declare(strict_types=1);

namespace App\Lsp\Project;

use App\Lsp\File\File;
use App\Lsp\Plugin\PluginKind;
use App\Lsp\Plugin\PluginRepository;
use App\Lsp\Upload\UploadStorage;
use Doctrine\ORM\EntityManagerInterface;
use League\Flysystem\FilesystemException;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class AnalyzeProjectHandler
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ProjectAnalysisRepository $analyses,
        private readonly ProjectAnalyzer $analyzer,
        private readonly PluginRepository $plugins,
        private readonly UploadStorage $uploads,
    ) {}

    public function __invoke(AnalyzeProject $message): void
    {
        $file = $this->entityManager->find(File::class, $message->fileId);
        if ($file === null || !$this->analyzer->supports($file->getFilename())) {
            return;
        }

        $analysis = $this->analyses->findForFile($file);
        if ($analysis !== null && $analysis->isCurrent() && !$message->force) {
            return;
        }

        try {
            $findings = $this->analyzer->analyze($file->getFilename(), $this->uploads->read($file));
        } catch (FilesystemException) {
            return;
        }

        $plugins = [
            ...$this->plugins->resolve($findings->instruments, PluginKind::Instrument),
            ...$this->plugins->resolve(array_values(array_diff($findings->effects, $findings->instruments)), PluginKind::Effect),
        ];

        if ($analysis === null) {
            $this->entityManager->persist(new ProjectAnalysis($file, $findings, $plugins));
        } else {
            $analysis->record($findings, $plugins);
        }
        $this->entityManager->flush();
    }
}
