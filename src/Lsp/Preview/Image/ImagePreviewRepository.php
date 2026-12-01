<?php

declare(strict_types=1);

namespace App\Lsp\Preview\Image;

use App\Lsp\File\File;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ImagePreview>
 */
final class ImagePreviewRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ImagePreview::class);
    }

    public function findForFile(File $file): ?ImagePreview
    {
        return $this->findOneBy(['file' => $file]);
    }
}
