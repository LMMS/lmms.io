<?php

declare(strict_types=1);

namespace App\Lsp\Category;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AllowedExtension>
 */
final class AllowedExtensionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AllowedExtension::class);
    }

    /**
     * @return list<string> e.g. ".mmpz"
     */
    public function all(): array
    {
        return $this->createQueryBuilder('ae')
            ->select('DISTINCT ae.extension')
            ->orderBy('ae.extension')
            ->getQuery()
            ->getSingleColumnResult();
    }

    public function permits(string $extension): bool
    {
        return $extension !== '' && $this->createQueryBuilder('ae')
            ->select('COUNT(ae.id)')
            ->where('LOWER(ae.extension) = :extension')
            ->setParameter('extension', '.' . $extension)
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }
}
