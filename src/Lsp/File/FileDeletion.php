<?php

declare(strict_types=1);

namespace App\Lsp\File;

use Doctrine\ORM\EntityManagerInterface;
use League\Flysystem\FilesystemOperator;

final class FileDeletion
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FilesystemOperator $lspUploadsStorage,
    ) {}

    /**
     * Deletes the row, which takes its comments and ratings with it, and then
     * the upload. One place, so a caller can't remove one and leave the other.
     */
    public function delete(File $file): void
    {
        $id = $file->getId();

        $this->entityManager->remove($file);
        $this->entityManager->flush();

        $this->lspUploadsStorage->delete((string) $id);
    }
}
