<?php

declare(strict_types=1);

namespace App\Lsp\Category;

use App\Lsp\File\File;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Category>
 */
final class CategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Category::class);
    }

    /**
     * @return list<CategoryCount>
     */
    public function withCounts(): array
    {
        $categories = $this->getEntityManager()->createQuery(
            'SELECT c.id, c.name, COUNT(p.id) AS file_count
            FROM ' . Category::class . ' c
            LEFT JOIN ' . File::class . ' p WITH p.category = c
            GROUP BY c.id, c.name
            ORDER BY c.id',
        )->getArrayResult();

        $subcategories = $this->getEntityManager()->createQuery(
            'SELECT IDENTITY(s.category) AS category_id, s.name, COUNT(p.id) AS file_count
            FROM ' . Subcategory::class . ' s
            LEFT JOIN ' . File::class . ' p WITH p.subcategory = s AND p.category = s.category
            GROUP BY s.category, s.name
            ORDER BY s.name',
        )->getArrayResult();

        $byCategory = [];
        foreach ($subcategories as $row) {
            $byCategory[$row['category_id']][] = new SubcategoryCount($row['name'], (int) $row['file_count']);
        }

        return array_map(
            fn (array $row): CategoryCount => new CategoryCount($row['name'], (int) $row['file_count'], $byCategory[$row['id']] ?? []),
            $categories,
        );
    }
}
