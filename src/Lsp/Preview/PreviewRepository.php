<?php

declare(strict_types=1);

namespace App\Lsp\Preview;

use App\Lsp\File\File;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Preview>
 */
final class PreviewRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Preview::class);
    }

    /**
     * @return list<Preview>
     */
    public function findForFile(File $file): array
    {
        return $this->findBy(['file' => $file]);
    }
}
