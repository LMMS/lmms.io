<?php

declare(strict_types=1);

namespace App\Twig\Runtime;

use League\Flysystem\FilesystemOperator;
use Twig\Extension\RuntimeExtensionInterface;

final class LspExtensionRuntime implements RuntimeExtensionInterface
{
    public function __construct(private readonly FilesystemOperator $lspPreviewsStorage) {}

    public function previewUrl(string $location): string
    {
        return $this->lspPreviewsStorage->publicUrl($location);
    }
}
