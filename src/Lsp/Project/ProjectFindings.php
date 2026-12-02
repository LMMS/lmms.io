<?php

declare(strict_types=1);

namespace App\Lsp\Project;

final readonly class ProjectFindings
{
    /**
     * @param list<RenderIssue> $renderIssues
     * @param list<string>       $instruments
     * @param list<string>       $effects
     */
    public function __construct(
        public ?string $lmmsVersion,
        public array $renderIssues,
        public array $instruments,
        public array $effects,
    ) {}
}
