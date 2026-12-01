<?php

declare(strict_types=1);

namespace App\Lsp\Preview\Image;

final readonly class GenerateImagePreview
{
    public function __construct(
        public int $fileId,
        public bool $force = false,
    ) {}
}
