<?php

declare(strict_types=1);

namespace App\Lsp\Rating;

use App\Lsp\Project\Project;
use App\Security\User;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RatingRepository::class)]
#[ORM\Table(name: 'ratings')]
class Rating
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'file_id', nullable: false)]
        private Project $project,

        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private User $user,

        #[ORM\Column(type: 'smallint')]
        private int $stars,
    ) {}

    public function getStars(): int
    {
        return $this->stars;
    }

    public function setStars(int $stars): void
    {
        $this->stars = $stars;
    }
}
