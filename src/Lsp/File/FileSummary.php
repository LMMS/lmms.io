<?php

declare(strict_types=1);

namespace App\Lsp\File;

final readonly class FileSummary
{
    public function __construct(
        public int $id,
        public string $filename,
        public ?string $description,
        public string $category,
        public string $subcategory,
        public string $license,
        public int $size,
        public int $downloads,
        public ?\DateTimeImmutable $createdAt,
        public ?\DateTimeImmutable $updatedAt,
        public string $authorLogin,
        public ?string $authorName,
        public int $commentCount,
        public float $rating,
        public int $ratingCount,
        public ?string $previewLocation,
        public ?int $previewWidth,
        public ?int $previewHeight,
    ) {}

    public function wasEdited(): bool
    {
        return $this->updatedAt !== null && $this->updatedAt != $this->createdAt;
    }
}
