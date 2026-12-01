<?php

declare(strict_types=1);

namespace App\Lsp\Submission;

use App\Lsp\Category\Subcategory;
use App\Lsp\License\License;
use Doctrine\ORM\EntityManagerInterface;

final class FileTypeCatalog
{
    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    /**
     * @return list<string>
     */
    public function allowedExtensions(): array
    {
        return $this->entityManager->createQuery(
            'SELECT DISTINCT ft.extension FROM ' . FileType::class . ' ft ORDER BY ft.extension',
        )->getSingleColumnResult();
    }

    /**
     * @return list<array{value: string}>
     */
    public function categoriesFor(string $extension): array
    {
        return $this->entityManager->createQuery(
            'SELECT CONCAT(c.name, \' - \', s.name) AS value
            FROM ' . FileType::class . ' ft
            JOIN ft.category c
            JOIN ' . Subcategory::class . ' s WITH s.category = c
            WHERE LOWER(ft.extension) = LOWER(:ext)
            ORDER BY c.name, s.name',
        )
            ->setParameter('ext', $extension)
            ->getArrayResult();
    }

    /**
     * @return list<string>
     */
    public function licenses(): array
    {
        return $this->entityManager->createQuery(
            'SELECT l.name FROM ' . License::class . ' l ORDER BY l.name',
        )->getSingleColumnResult();
    }

    public function licenseByName(string $name): ?License
    {
        return $this->entityManager->getRepository(License::class)->findOneBy(['name' => $name]);
    }

    public function permits(string $extension): bool
    {
        return $this->categoriesFor($extension) !== [];
    }

    public function extensionOf(string $filename): string
    {
        $ext  = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $base = strtolower(pathinfo($filename, PATHINFO_FILENAME));
        if (str_ends_with($base, '.tar')) {
            return '.tar.' . $ext;
        }
        return '.' . $ext;
    }
}
