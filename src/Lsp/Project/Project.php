<?php

declare(strict_types=1);

namespace App\Lsp\Project;

use App\Lsp\Category;
use App\Lsp\License;
use App\Lsp\Subcategory;
use App\Security\User;
use Doctrine\ORM\Mapping as ORM;

/**
 * The upload itself is stored in the LSP data dir, named by id.
 */
#[ORM\Entity(repositoryClass: ProjectRepository::class)]
#[ORM\Table(name: 'files')]
class Project
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'category', nullable: false)]
    private Category $category;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'subcategory', nullable: false)]
    private Subcategory $subcategory;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $insertDate;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updateDate;

    #[ORM\Column]
    private int $downloads = 0;

    public function __construct(
        #[ORM\Column]
        private string $filename,

        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private User $user,

        Subcategory $subcategory,

        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private License $license,

        #[ORM\Column(type: 'text', nullable: true)]
        private ?string $description,

        #[ORM\Column]
        private int $size,

        #[ORM\Column(length: 40)]
        private string $hash,
    ) {
        $this->setSubcategory($subcategory);
        $this->insertDate = $this->updateDate = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFilename(): string
    {
        return $this->filename;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getCategory(): Category
    {
        return $this->category;
    }

    public function getSubcategory(): Subcategory
    {
        return $this->subcategory;
    }

    public function getLicense(): License
    {
        return $this->license;
    }

    public function getSize(): int
    {
        return $this->size;
    }

    public function getHash(): string
    {
        return $this->hash;
    }

    public function edit(Subcategory $subcategory, License $license, string $description): void
    {
        $this->setSubcategory($subcategory);
        $this->license     = $license;
        $this->description = $description;
        $this->updateDate  = new \DateTimeImmutable();
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user->getId() === $user->getId();
    }

    public function canBeEditedBy(User $user): bool
    {
        return $this->isOwnedBy($user) || $user->isAdmin();
    }

    public function canBeRatedBy(User $user): bool
    {
        return !$this->isOwnedBy($user);
    }

    // The category column duplicates the subcategory's, so it always follows it
    private function setSubcategory(Subcategory $subcategory): void
    {
        $this->subcategory = $subcategory;
        $this->category    = $subcategory->getCategory();
    }
}
