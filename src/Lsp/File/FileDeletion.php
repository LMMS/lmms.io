<?php

declare(strict_types=1);

namespace App\Lsp\File;

use Doctrine\ORM\EntityManagerInterface;

final class FileDeletion
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly string $lspDataDir,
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

        $path = $this->lspDataDir . '/' . $id;
        if (file_exists($path)) {
            unlink($path);
        }
    }
}
