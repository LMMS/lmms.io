<?php

declare(strict_types=1);

namespace App\Lsp\Category;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Subcategory>
 */
final class SubcategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Subcategory::class);
    }

    public function queryForExtension(string $extension): QueryBuilder
    {
        return $this->createQueryBuilder('s')
            ->addSelect('c')
            ->join('s.category', 'c')
            ->join(AllowedExtension::class, 'ae', 'WITH', 'ae.category = c')
            ->where('LOWER(ae.extension) = :extension')
            ->setParameter('extension', '.' . $extension)
            ->orderBy('c.name')
            ->addOrderBy('s.name');
    }
}
