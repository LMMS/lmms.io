<?php

declare(strict_types=1);

namespace App\Lsp\License;

final readonly class LicenseCount
{
    public function __construct(
        public string $name,
        public int $files,
    ) {}
}
