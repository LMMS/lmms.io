<?php

declare(strict_types=1);

namespace App\Lsp\Project;

final readonly class AnalyzeProject
{
    public function __construct(
        public int $fileId,
        public bool $force = false,
    ) {}
}
