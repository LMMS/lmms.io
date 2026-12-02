<?php

declare(strict_types=1);

namespace App\Lsp\File;

use App\Lsp\Category\Category;
use App\Lsp\Category\Subcategory;
use App\Lsp\License\License;
use App\Lsp\Upload\Filename;
use App\Security\User;
use Doctrine\ORM\Mapping as ORM;

/**
 * The upload itself is in upload storage, named by id.
 */
#[ORM\Entity(repositoryClass: FileRepository::class)]
#[ORM\Table(name: 'files')]
#[ORM\Index(columns: ['created_at'])]
#[ORM\Index(columns: ['category_id', 'created_at'])]
#[ORM\Index(columns: ['category_id', 'subcategory_id', 'created_at'])]
#[ORM\Index(columns: ['hash'])]
class File
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // NULL where the old upload code failed to look them up
    #[ORM\ManyToOne]
    private ?Category $category;

    #[ORM\ManyToOne]
    private ?Subcategory $subcategory;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $user;

    #[ORM\ManyToOne]
    private ?License $license;

    #[ORM\Column(nullable: true, options: ['default' => 'CURRENT_TIMESTAMP'])]
    private ?\DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt;

    #[ORM\Column(options: ['default' => 0])]
    private int $downloads = 0;

    public function __construct(
        #[ORM\Column]
        private string $filename,

        User $user,
        Subcategory $subcategory,
        License $license,

        #[ORM\Column(type: 'text', length: 65535, nullable: true)]
        private ?string $description,

        #[ORM\Column]
        private int $size,

        #[ORM\Column(length: 40)]
        private string $hash,
    ) {
        $this->user    = $user;
        $this->license = $license;
        $this->setSubcategory($subcategory);
        $this->createdAt = $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getFilename(): string
    {
        return $this->filename;
    }

    public function getExtension(): string
    {
        return Filename::extension($this->filename);
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function getSubcategory(): ?Subcategory
    {
        return $this->subcategory;
    }

    public function getLicense(): ?License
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
        $this->updatedAt   = new \DateTimeImmutable();
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user?->getId() === $user->getId();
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
