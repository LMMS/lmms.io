<?php

declare(strict_types=1);

namespace App\Lsp\File;

use Symfony\Component\HttpFoundation\InputBag;

final readonly class FileSearch
{
    public function __construct(
        public string $text = '',
        public string $sort = 'date',
        public string $order = 'DESC',
        public int $page = 0,
        public bool $inComments = false,
    ) {}

    public static function fromQuery(InputBag $query): self
    {
        $sort = $query->getString('sort');

        return new self(
            text:       $query->getString('search') ?: $query->getString('q'),
            sort:       in_array($sort, ['downloads', 'rating'], true) ? $sort : 'date',
            order:      strtoupper($query->getString('order')) === 'ASC' ? 'ASC' : 'DESC',
            page:       max(0, $query->getInt('page')),
            inComments: $query->getBoolean('commentsearch'),
        );
    }
}
