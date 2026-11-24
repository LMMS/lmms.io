<?php

declare(strict_types=1);

namespace App\Lsp\Comment;

use App\Lsp\Project\Project;
use App\Security\User;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CommentRepository::class)]
#[ORM\Table(name: 'comments')]
class Comment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(options: ['default' => 'CURRENT_TIMESTAMP'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $user;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'file_id', nullable: false, onDelete: 'CASCADE')]
        private Project $project,

        User $user,

        #[ORM\Column(type: 'text', length: 65535)]
        private string $text,
    ) {
        $this->user = $user;
        $this->createdAt = new \DateTimeImmutable();
    }
}
