<?php

declare(strict_types=1);

namespace App\Lsp\Project;

use App\Lsp\File\File;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ProjectAnalysis>
 */
final class ProjectAnalysisRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProjectAnalysis::class);
    }

    public function findForFile(File $file): ?ProjectAnalysis
    {
        return $this->findOneBy(['file' => $file]);
    }
}
