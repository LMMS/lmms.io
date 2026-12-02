<?php

declare(strict_types=1);

namespace App\Lsp\Preview;

use League\Flysystem\FilesystemOperator;

final readonly class PreviewStorage
{
    public function __construct(
        private FilesystemOperator $lspPreviewsStorage,
    ) {}

    public function write(string $location, string $contents): void
    {
        $this->lspPreviewsStorage->write($location, $contents);
    }

    public function delete(string $location): void
    {
        $this->lspPreviewsStorage->delete($location);
    }

    public function url(string $location): string
    {
        return $this->lspPreviewsStorage->publicUrl($location);
    }
}
