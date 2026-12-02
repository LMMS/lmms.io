<?php

declare(strict_types=1);

namespace App\Lsp\Category;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AllowedExtensionRepository::class)]
#[ORM\Table(name: 'filetypes')]
class AllowedExtension
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    private string $extension = '';

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Category $category;
}
