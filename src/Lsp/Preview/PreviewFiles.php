<?php

declare(strict_types=1);

namespace App\Lsp\Preview;

use League\Flysystem\FilesystemOperator;

final class PreviewFiles
{
    public function __construct(
        private readonly FilesystemOperator $lspPreviewsStorage,
    ) {}

    public function delete(Preview $preview): void
    {
        $this->lspPreviewsStorage->delete($preview->getLocation());
    }
}
