<?php

declare(strict_types=1);

namespace App\Twig\Runtime;

use App\Lsp\Category\CategoryCount;
use App\Lsp\Category\CategoryRepository;
use League\Flysystem\FilesystemOperator;
use Twig\Extension\RuntimeExtensionInterface;

final class LspExtensionRuntime implements RuntimeExtensionInterface
{
    /** @var list<CategoryCount>|null */
    private ?array $categories = null;

    public function __construct(
        private readonly FilesystemOperator $lspPreviewsStorage,
        private readonly CategoryRepository $categoryRepository,
    ) {}

    public function previewUrl(string $location): string
    {
        return $this->lspPreviewsStorage->publicUrl($location);
    }

    /**
     * @return list<CategoryCount>
     */
    public function categories(): array
    {
        return $this->categories ??= $this->categoryRepository->withCounts();
    }
}
