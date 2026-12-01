<?php

declare(strict_types=1);

namespace App\Lsp\Account;

use App\Lsp\Comment\Comment;
use App\Lsp\File\File;
use App\Lsp\Rating\Rating;
use App\Security\User;
use Doctrine\ORM\EntityManagerInterface;

final class UserDeletion
{
    private const CONTENT = [File::class, Comment::class, Rating::class];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly string $lspDataDir,
    ) {}

    public function delete(User $user): void
    {
        $fileIds = $this->entityManager->wrapInTransaction(function () use ($user): array {
            $fileIds = $this->entityManager
                ->createQuery('SELECT f.id FROM ' . File::class . ' f WHERE f.user = :user')
                ->setParameter('user', $user)
                ->getSingleColumnResult();

            foreach (self::CONTENT as $entity) {
                $this->entityManager
                    ->createQuery('DELETE FROM ' . $entity . ' e WHERE e.user = :user')
                    ->setParameter('user', $user)
                    ->execute();
            }

            $this->entityManager->remove($user);
            $this->entityManager->flush();

            return $fileIds;
        });

        foreach ($fileIds as $id) {
            $path = $this->lspDataDir . '/' . $id;
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }
}
