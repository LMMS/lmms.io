<?php

declare(strict_types=1);

namespace App\Lsp\Comment;

use App\Lsp\File\File;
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

    public function add(File $file, User $user, string $text): void
    {
        $this->getEntityManager()->persist(new Comment($file, $user, $text));
        $this->getEntityManager()->flush();
    }
}
