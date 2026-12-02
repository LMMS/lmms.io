<?php

declare(strict_types=1);

namespace App\Lsp\File;

use App\Lsp\Category\Subcategory;
use App\Lsp\License\License;
use App\Lsp\Validator\NoBlockedLinks;
use Symfony\Component\Validator\Constraints as Assert;

final class FileDetails
{
    #[Assert\NotNull(message: 'Please choose a category from the list.')]
    public ?Subcategory $subcategory = null;

    #[Assert\NotNull(message: 'Please choose a license from the list.')]
    public ?License $license = null;

    #[NoBlockedLinks]
    public string $description = '';

    public static function of(File $file): self
    {
        $details = new self();
        $details->subcategory = $file->getSubcategory();
        $details->license     = $file->getLicense();
        $details->description = $file->getDescription() ?? '';

        return $details;
    }
}
