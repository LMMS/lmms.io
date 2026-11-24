<?php

declare(strict_types=1);

namespace App\Lsp\Rating;

use App\Lsp\Project\Project;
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

    public function set(Project $project, User $user, int $stars): void
    {
        $rating = $this->findOneBy(['project' => $project, 'user' => $user]);

        if ($rating !== null) {
            $rating->setStars($stars);
        } else {
            $this->getEntityManager()->persist(new Rating($project, $user, $stars));
        }

        $this->getEntityManager()->flush();
    }
}
