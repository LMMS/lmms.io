<?php

declare(strict_types=1);

namespace App\Lsp\Account;

use App\Lsp\Comment\Comment;
use App\Lsp\File\File;
use App\Lsp\Preview\Preview;
use App\Lsp\Preview\PreviewStorage;
use App\Lsp\Rating\Rating;
use App\Lsp\Upload\UploadStorage;
use App\Security\User;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DeleteUser
{
    private const CONTENT = [File::class, Comment::class, Rating::class];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private UploadStorage $uploads,
        private PreviewStorage $previewStorage,
    ) {}

    public function __invoke(User $user): void
    {
        [$fileIds, $previews] = $this->entityManager->wrapInTransaction(function () use ($user): array {
            $fileIds = $this->entityManager
                ->createQuery('SELECT p.id FROM ' . File::class . ' p WHERE p.user = :user')
                ->setParameter('user', $user)
                ->getSingleColumnResult();
            $previews = $this->entityManager
                ->createQuery('SELECT pv FROM ' . Preview::class . ' pv JOIN pv.file p WHERE p.user = :user')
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
            $this->uploads->delete($id);
        }

        foreach ($previews as $preview) {
            $this->previewStorage->delete($preview->getLocation());
        }
    }
}
