<?php

declare(strict_types=1);

namespace App\Lsp;

use App\Lsp\Project\Project;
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
     * @return list<array{name: string, count: int, url: string, active: bool, subcategories: list<array{name: string, count: int, url: string, active: bool}>}>
     */
    public function getAll(string $activeCategory = '', string $activeSubcategory = ''): array
    {
        $rows = $this->getEntityManager()->createQuery(
            'SELECT c.id, c.name, COUNT(p.id) AS file_count
            FROM ' . Category::class . ' c
            LEFT JOIN ' . Project::class . ' p WITH p.category = c
            GROUP BY c.id, c.name
            ORDER BY c.id',
        )->getArrayResult();

        $result = [];
        foreach ($rows as $row) {
            $active   = $activeCategory !== '' && $activeCategory === $row['name'];
            $result[] = [
                'name'          => $row['name'],
                'count'         => (int) $row['file_count'],
                'url'           => '/lsp?action=browse&category=' . rawurlencode($row['name']),
                'active'        => $active,
                'subcategories' => $active ? $this->getSubcategories($row['name'], $row['id'], $activeSubcategory) : [],
            ];
        }

        return $result;
    }

    // From the form's "Category - Subcategory" value
    public function resolveCombined(string $categorySubcategory): ?Subcategory
    {
        [$categoryName, $subcategoryName] = array_map('trim', explode(' - ', $categorySubcategory, 2)) + ['', ''];

        return $this->getEntityManager()->createQuery(
            'SELECT s, c FROM ' . Subcategory::class . ' s
            JOIN s.category c
            WHERE c.name = :category AND LOWER(s.name) = LOWER(:subcategory)',
        )
            ->setParameter('category', $categoryName)
            ->setParameter('subcategory', $subcategoryName)
            ->setMaxResults(1)
            ->getOneOrNullResult();
    }

    private function getSubcategories(string $category, int $categoryId, string $activeSubcategory): array
    {
        $rows = $this->getEntityManager()->createQuery(
            'SELECT s.name, COUNT(p.id) AS file_count
            FROM ' . Subcategory::class . ' s
            LEFT JOIN ' . Project::class . ' p WITH p.subcategory = s AND p.category = :id
            WHERE s.category = :id
            GROUP BY s.name
            ORDER BY s.name',
        )
            ->setParameter('id', $categoryId)
            ->getArrayResult();

        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'name'   => $row['name'],
                'count'  => (int) $row['file_count'],
                'url'    => '/lsp?action=browse&category=' . rawurlencode($category)
                          . '&subcategory=' . rawurlencode($row['name']),
                'active' => $activeSubcategory === $row['name'],
            ];
        }

        return $result;
    }
}
