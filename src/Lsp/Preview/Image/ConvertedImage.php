<?php

declare(strict_types=1);

namespace App\Lsp\Preview\Image;

final readonly class ConvertedImage
{
    public function __construct(
        public string $contents,
        public int $width,
        public int $height,
    ) {}
}
