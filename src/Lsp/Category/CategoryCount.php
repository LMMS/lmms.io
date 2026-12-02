<?php

declare(strict_types=1);

namespace App\Lsp\Category;

final readonly class CategoryCount
{
    /**
     * @param list<SubcategoryCount> $subcategories
     */
    public function __construct(
        public string $name,
        public int $count,
        public array $subcategories,
    ) {}
}
