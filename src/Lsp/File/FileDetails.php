<?php

declare(strict_types=1);

namespace App\Lsp\File;

use App\Lsp\Validator\NoBlockedLinks;

final class FileDetails
{
    public string $category = '';

    public string $license = '';

    #[NoBlockedLinks]
    public string $description = '';

    public static function of(File $file): self
    {
        $details = new self();
        $details->category    = ($file->getCategory()?->getName() ?? '') . ' - ' . ($file->getSubcategory()?->getName() ?? '');
        $details->license     = $file->getLicense()?->getName() ?? '';
        $details->description = $file->getDescription() ?? '';

        return $details;
    }
}
