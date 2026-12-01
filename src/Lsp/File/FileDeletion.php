<?php

declare(strict_types=1);

namespace App\Lsp\File;

use App\Lsp\Preview\PreviewFiles;
use App\Lsp\Preview\PreviewRepository;
use Doctrine\ORM\EntityManagerInterface;
use League\Flysystem\FilesystemOperator;

final class FileDeletion
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FilesystemOperator $lspUploadsStorage,
        private readonly PreviewRepository $previews,
        private readonly PreviewFiles $previewFiles,
    ) {}

    /**
     * Deletes the row, which takes its comments, ratings and previews with it,
     * and then the stored files. One place, so a caller can't remove one and
     * leave the other.
     */
    public function delete(File $file): void
    {
        $id = $file->getId();
        $previews = $this->previews->findForFile($file);

        foreach ($previews as $preview) {
            $this->entityManager->remove($preview);
        }
        $this->entityManager->remove($file);
        $this->entityManager->flush();

        $this->lspUploadsStorage->delete((string) $id);
        foreach ($previews as $preview) {
            $this->previewFiles->delete($preview);
        }
    }
}
