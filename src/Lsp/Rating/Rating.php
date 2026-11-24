<?php

declare(strict_types=1);

namespace App\Lsp\Rating;

use App\Lsp\Project\Project;
use App\Security\User;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RatingRepository::class)]
#[ORM\Table(name: 'ratings')]
#[ORM\UniqueConstraint(columns: ['file_id', 'user_id'])]
class Rating
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $user;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'file_id', nullable: false, onDelete: 'CASCADE')]
        private Project $project,

        User $user,

        #[ORM\Column(type: 'smallint')]
        private int $stars,
    ) {
        $this->user = $user;
    }

    public function getStars(): int
    {
        return $this->stars;
    }

    public function setStars(int $stars): void
    {
        $this->stars = $stars;
    }
}
