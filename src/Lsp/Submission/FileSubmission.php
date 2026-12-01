<?php

declare(strict_types=1);

namespace App\Lsp\Submission;

use App\Lsp\Category\CategoryRepository;
use App\Lsp\File\File;
use App\Lsp\File\FileDetails;
use App\Lsp\Preview\Image\GenerateImagePreview;
use App\Security\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

final class FileSubmission
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CategoryRepository $categories,
        private readonly FileTypeCatalog $fileTypes,
        private readonly DraftStorage $drafts,
        private readonly MessageBusInterface $bus,
    ) {}

    /**
     * Resolves the form's category/subcategory/license names, inserts the
     * file row, then moves the draft to the new row id in upload storage.
     * The insert + promote pair is coupled — the stored name is the freshly
     * minted DB id — and a caller forgetting either leaves the system in an
     * inconsistent state.
     *
     * @throws InvalidSubmissionException when the category or license isn't one we know
     */
    public function accept(string $draftToken, string $filename, FileDetails $details, User $user): int
    {
        $file = new File(
            filename:    $filename,
            user:        $user,
            subcategory: $this->categories->resolveCombined($details->category)
                ?? throw new InvalidSubmissionException(),
            license:     $this->fileTypes->licenseByName($details->license)
                ?? throw new InvalidSubmissionException(),
            description: $details->description,
            size:        $this->drafts->size($draftToken),
            hash:        $this->drafts->hash($draftToken),
        );

        $this->entityManager->persist($file);
        $this->entityManager->flush();

        $this->drafts->promoteTo($draftToken, (string) $file->getId());

        $this->bus->dispatch(new GenerateImagePreview($file->getId()));

        return $file->getId();
    }
}
