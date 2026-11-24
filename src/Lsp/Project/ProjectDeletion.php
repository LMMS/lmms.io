<?php

declare(strict_types=1);

namespace App\Lsp\Project;

use App\Lsp\Comment\Comment;
use App\Lsp\Rating\Rating;
use Doctrine\ORM\EntityManagerInterface;

final class ProjectDeletion
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly string $lspDataDir,
    ) {}

    /**
     * Cascade-deletes a project: dependent comments and ratings first, then
     * the file row, then the on-disk blob. Done in one place so a caller
     * can't drop the row but leave the blob (or vice versa).
     */
    public function delete(Project $project): void
    {
        $id = $project->getId();

        $this->entityManager->wrapInTransaction(function () use ($project): void {
            foreach ([Comment::class, Rating::class] as $dependent) {
                $this->entityManager->createQuery('DELETE FROM ' . $dependent . ' d WHERE d.project = :project')
                    ->setParameter('project', $project)
                    ->execute();
            }

            $this->entityManager->remove($project);
        });

        $path = $this->lspDataDir . '/' . $id;
        if (file_exists($path)) {
            unlink($path);
        }
    }
}
