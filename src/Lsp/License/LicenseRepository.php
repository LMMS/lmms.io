<?php

declare(strict_types=1);

namespace App\Lsp\License;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<License>
 */
final class LicenseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, License::class);
    }

    public function findDefault(): ?License
    {
        return $this->findOneBy(['name' => License::DEFAULT]);
    }
}
