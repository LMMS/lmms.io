<?php

declare(strict_types=1);

namespace App\Lsp\Draft;

use App\Lsp\File\File;
use App\Lsp\File\FileDetails;
use App\Lsp\Preview\Image\GenerateImagePreview;
use App\Lsp\Project\AnalyzeProject;
use App\Security\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class PublishDraft
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private DraftStore $drafts,
        private MessageBusInterface $bus,
    ) {}

    public function __invoke(Draft $draft, FileDetails $details, User $user): File
    {
        $file = new File(
            filename:    $draft->filename,
            user:        $user,
            subcategory: $details->subcategory,
            license:     $details->license,
            description: $details->description,
            size:        $draft->size,
            hash:        $this->drafts->checksum($draft),
        );

        $this->entityManager->persist($file);
        $this->entityManager->flush();

        $this->drafts->publish($draft, $file);

        $this->bus->dispatch(new GenerateImagePreview($file->getId()));
        $this->bus->dispatch(new AnalyzeProject($file->getId()));

        return $file;
    }
}
