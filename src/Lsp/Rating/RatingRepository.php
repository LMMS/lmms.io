<?php

declare(strict_types=1);

namespace App\Lsp\Rating;

use App\Lsp\File\File;
use App\Security\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Rating>
 */
final class RatingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Rating::class);
    }

    public function set(File $file, User $user, int $stars): void
    {
        $rating = $this->findOneBy(['file' => $file, 'user' => $user]);

        if ($rating !== null) {
            $rating->setStars($stars);
        } else {
            $this->getEntityManager()->persist(new Rating($file, $user, $stars));
        }

        $this->getEntityManager()->flush();
    }

    public function starsBy(File $file, User $user): int
    {
        return $this->findOneBy(['file' => $file, 'user' => $user])?->getStars() ?? 0;
    }
}
