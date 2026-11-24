<?php

declare(strict_types=1);

namespace App\Lsp\Comment;

use App\Lsp\Project\Project;
use App\Security\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Comment>
 */
final class CommentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Comment::class);
    }

    public function add(Project $project, User $user, string $text): void
    {
        $this->getEntityManager()->persist(new Comment($project, $user, $text));
        $this->getEntityManager()->flush();
    }
}
