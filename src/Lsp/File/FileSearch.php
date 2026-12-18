<?php

declare(strict_types=1);

namespace App\Lsp\File;

use Symfony\Component\HttpFoundation\InputBag;

final readonly class FileSearch
{
    public const SORTS = ['date', 'downloads', 'total_downloads', 'rating'];

    private const MAX_PLUGINS = 10;

    /**
     * @param list<string> $plugins
     */
    public function __construct(
        public string $text = '',
        public string $sort = 'date',
        public string $order = 'DESC',
        public int $page = 0,
        public bool $inComments = false,
        public array $plugins = [],
        public string $license = '',
    ) {}

    public static function fromQuery(InputBag $query): self
    {
        $sort = $query->getString('sort');

        return new self(
            text:       $query->getString('search') ?: $query->getString('q'),
            sort:       in_array($sort, self::SORTS, true) ? $sort : 'date',
            order:      strtoupper($query->getString('order')) === 'ASC' ? 'ASC' : 'DESC',
            page:       max(0, $query->getInt('page')),
            inComments: $query->getBoolean('commentsearch'),
            plugins:    self::plugins($query->all()['plugins'] ?? []),
            license:    mb_substr(trim($query->getString('license')), 0, 255),
        );
    }

    public function withoutLicense(): self
    {
        return new self(...[...get_object_vars($this), 'license' => '']);
    }

    /**
     * @return list<string>
     */
    private static function plugins(mixed $value): array
    {
        $names = array_filter(
            is_array($value) ? $value : explode(',', (string) $value),
            static fn (mixed $name) => is_string($name) && preg_match('/^[a-z0-9_-]{1,64}$/', $name) === 1,
        );

        return array_slice(array_values(array_unique($names)), 0, self::MAX_PLUGINS);
    }
}
