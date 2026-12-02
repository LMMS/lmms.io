<?php

declare(strict_types=1);

namespace App\Lsp\Category;

final readonly class SubcategoryCount
{
    public function __construct(
        public string $name,
        public int $count,
    ) {}
}
