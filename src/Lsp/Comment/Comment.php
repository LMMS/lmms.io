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

    #[ORM\Column]
    private \DateTimeImmutable $date;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'file_id', nullable: false)]
        private Project $project,

        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private User $user,

        #[ORM\Column(type: 'text')]
        private string $text,
    ) {
        $this->date = new \DateTimeImmutable();
    }
}
