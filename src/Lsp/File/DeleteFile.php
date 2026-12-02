<?php

declare(strict_types=1);

namespace App\Lsp\File;

use App\Lsp\Preview\PreviewRepository;
use App\Lsp\Preview\PreviewStorage;
use App\Lsp\Upload\UploadStorage;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DeleteFile
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private PreviewRepository $previews,
        private UploadStorage $uploads,
        private PreviewStorage $previewStorage,
    ) {}

    public function __invoke(File $file): void
    {
        $id = $file->getId();
        $previews = $this->previews->findForFile($file);

        foreach ($previews as $preview) {
            $this->entityManager->remove($preview);
        }
        $this->entityManager->remove($file);
        $this->entityManager->flush();

        $this->uploads->delete($id);
        foreach ($previews as $preview) {
            $this->previewStorage->delete($preview->getLocation());
        }
    }
}
