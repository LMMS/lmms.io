<?php

declare(strict_types=1);

namespace App\Lsp\Draft;

final readonly class Draft
{
    public function __construct(
        public string $token,
        public string $filename,
        public int $size,
    ) {}
}
