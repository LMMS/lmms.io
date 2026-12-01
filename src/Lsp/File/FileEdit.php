<?php

declare(strict_types=1);

namespace App\Lsp\File;

use App\Lsp\CategoryRepository;
use App\Lsp\Submission\FileTypeCatalog;
use App\Lsp\Submission\InvalidSubmissionException;
use Doctrine\ORM\EntityManagerInterface;

final class FileEdit
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CategoryRepository $categories,
        private readonly FileTypeCatalog $fileTypes,
    ) {}

    /**
     * @throws InvalidSubmissionException when the category or license isn't one we know
     */
    public function apply(File $file, EditMetadata $meta): void
    {
        $file->edit(
            $this->categories->resolveCombined($meta->categorySubcategory)
                ?? throw new InvalidSubmissionException(),
            $this->fileTypes->licenseByName($meta->licenseName)
                ?? throw new InvalidSubmissionException(),
            $meta->description,
        );

        $this->entityManager->flush();
    }
}
