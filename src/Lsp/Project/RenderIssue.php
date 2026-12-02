<?php

declare(strict_types=1);

namespace App\Lsp\Project;

enum RenderIssue: string
{
    case Unreadable = 'unreadable';
    case NotASong = 'not_song';
    case ExternalPlugins = 'external_plugins';
    case ExternalFiles = 'external_files';

    public function isBlocking(): bool
    {
        return match ($this) {
            self::Unreadable, self::NotASong => true,
            self::ExternalPlugins, self::ExternalFiles => false,
        };
    }
}
