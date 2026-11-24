<?php

declare(strict_types=1);

namespace App\Lsp\Submission;

use App\Lsp\CategoryRepository;
use App\Lsp\Project\Project;
use App\Security\User;
use Doctrine\ORM\EntityManagerInterface;

final class ProjectSubmission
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
     * project row, then renames the draft's tmp file to the new row id under
     * the data dir. The insert + promote pair is coupled — the on-disk name
     * is the freshly minted DB id — and a caller forgetting either leaves the
     * system in an inconsistent state.
     *
     * @throws InvalidSubmissionException when the category or license isn't one we know
     */
    public function accept(string $draftPath, SubmissionMetadata $meta, User $user): int
    {
        $project = new Project(
            filename:    $meta->filename,
            user:        $user,
            subcategory: $this->categories->resolveCombined($meta->categorySubcategory)
                ?? throw new InvalidSubmissionException(),
            license:     $this->fileTypes->licenseByName($meta->licenseName)
                ?? throw new InvalidSubmissionException(),
            description: $meta->description,
            size:        $meta->size,
            hash:        $this->drafts->hash($draftPath),
        );

        $this->entityManager->persist($project);
        $this->entityManager->flush();

        $this->drafts->promoteTo($draftPath, $this->lspDataDir . '/' . $project->getId());

        return $project->getId();
    }
}
