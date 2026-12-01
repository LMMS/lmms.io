<?php

declare(strict_types=1);

namespace App\Lsp\Preview\Image;

use App\Lsp\File\File;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class GenerateImagePreviewHandler
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ImagePreviewRepository $imagePreviews,
        private readonly ImagePreviewGenerator $previews,
    ) {}

    public function __invoke(GenerateImagePreview $message): void
    {
        $file = $this->entityManager->find(File::class, $message->fileId);
        if ($file === null || (!$message->force && $this->imagePreviews->findForFile($file) !== null)) {
            return;
        }

        $this->previews->generate($file);
    }
}
