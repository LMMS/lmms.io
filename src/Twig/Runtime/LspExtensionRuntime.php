<?php

declare(strict_types=1);

namespace App\Twig\Runtime;

use App\Lsp\Category\CategoryCount;
use App\Lsp\Category\CategoryRepository;
use App\Lsp\Preview\PreviewStorage;
use Twig\Extension\RuntimeExtensionInterface;

final class LspExtensionRuntime implements RuntimeExtensionInterface
{
    /** @var list<CategoryCount>|null */
    private ?array $categories = null;

    public function __construct(
        private readonly PreviewStorage $previewStorage,
        private readonly CategoryRepository $categoryRepository,
    ) {}

    public function previewUrl(string $location): string
    {
        return $this->previewStorage->url($location);
    }

    /**
     * @return list<CategoryCount>
     */
    public function categories(): array
    {
        return $this->categories ??= $this->categoryRepository->withCounts();
    }
}
