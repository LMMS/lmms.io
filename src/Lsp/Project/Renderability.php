<?php

declare(strict_types=1);

namespace App\Lsp\Project;

enum Renderability: string
{
    case Complete = 'complete';
    case Incomplete = 'incomplete';
    case Impossible = 'impossible';

    /**
     * @param list<RenderIssue> $issues
     */
    public static function of(array $issues): self
    {
        return match (true) {
            $issues === [] => self::Complete,
            array_filter($issues, static fn (RenderIssue $issue) => $issue->isBlocking()) !== [] => self::Impossible,
            default => self::Incomplete,
        };
    }
}
