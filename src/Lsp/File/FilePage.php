<?php

declare(strict_types=1);

namespace App\Lsp\File;

final readonly class FilePage
{
    /**
     * @param list<FileSummary> $files
     */
    public function __construct(
        public array $files,
        public int $total,
        public int $page,
        public int $pageSize,
    ) {}

    public function pageCount(): int
    {
        return (int) ceil($this->total / $this->pageSize);
    }
}
