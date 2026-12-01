<?php

declare(strict_types=1);

namespace App\Lsp\Account;

use App\Lsp\Comment\Comment;
use App\Lsp\File\File;
use App\Lsp\Preview\Preview;
use App\Lsp\Preview\PreviewFiles;
use App\Lsp\Rating\Rating;
use App\Security\User;
use Doctrine\ORM\EntityManagerInterface;
use League\Flysystem\FilesystemOperator;

final class UserDeletion
{
    private const CONTENT = [File::class, Comment::class, Rating::class];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FilesystemOperator $lspUploadsStorage,
        private readonly PreviewFiles $previewFiles,
    ) {}

    public function delete(User $user): void
    {
        [$fileIds, $previews] = $this->entityManager->wrapInTransaction(function () use ($user): array {
            $fileIds = $this->entityManager
                ->createQuery('SELECT f.id FROM ' . File::class . ' f WHERE f.user = :user')
                ->setParameter('user', $user)
                ->getSingleColumnResult();
            $previews = $this->entityManager
                ->createQuery('SELECT p FROM ' . Preview::class . ' p JOIN p.file f WHERE f.user = :user')
                ->setParameter('user', $user)
                ->getResult();

            foreach (self::CONTENT as $entity) {
                $this->entityManager
                    ->createQuery('DELETE FROM ' . $entity . ' e WHERE e.user = :user')
                    ->setParameter('user', $user)
                    ->execute();
            }

            $this->entityManager->remove($user);
            $this->entityManager->flush();

            return [$fileIds, $previews];
        });

        foreach ($fileIds as $id) {
            $this->lspUploadsStorage->delete((string) $id);
        }

        foreach ($previews as $preview) {
            $this->previewFiles->delete($preview);
        }
    }
}
