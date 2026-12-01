<?php

declare(strict_types=1);

namespace App\Lsp\Submission;

use App\Lsp\Category\CategoryRepository;
use App\Lsp\File\File;
use App\Lsp\File\FileDetails;
use App\Security\User;
use Doctrine\ORM\EntityManagerInterface;

final class FileSubmission
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CategoryRepository $categories,
        private readonly FileTypeCatalog $fileTypes,
        private readonly DraftStorage $drafts,
        private readonly string $lspDataDir,
    ) {}

    /**
     * Resolves the form's category/subcategory/license names, inserts the
     * file row, then renames the draft's tmp file to the new row id under
     * the data dir. The insert + promote pair is coupled — the on-disk name
     * is the freshly minted DB id — and a caller forgetting either leaves the
     * system in an inconsistent state.
     *
     * @throws InvalidSubmissionException when the category or license isn't one we know
     */
    public function accept(string $draftPath, string $filename, FileDetails $details, User $user): int
    {
        $file = new File(
            filename:    $filename,
            user:        $user,
            subcategory: $this->categories->resolveCombined($details->category)
                ?? throw new InvalidSubmissionException(),
            license:     $this->fileTypes->licenseByName($details->license)
                ?? throw new InvalidSubmissionException(),
            description: $details->description,
            size:        filesize($draftPath),
            hash:        $this->drafts->hash($draftPath),
        );

        $this->entityManager->persist($file);
        $this->entityManager->flush();

        $this->drafts->promoteTo($draftPath, $this->lspDataDir . '/' . $file->getId());

        return $file->getId();
    }
}
