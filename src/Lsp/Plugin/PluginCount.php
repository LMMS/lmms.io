<?php

declare(strict_types=1);

namespace App\Lsp\Plugin;

final readonly class PluginCount
{
    public function __construct(
        public string $name,
        public string $label,
        public PluginKind $kind,
        public int $files,
    ) {}
}
