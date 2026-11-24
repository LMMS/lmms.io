<?php

declare(strict_types=1);

namespace App\Lsp\Submission;

use App\Lsp\Category;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'filetypes')]
class FileType
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    private string $extension = '';

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'category', nullable: false)]
    private Category $category;
}
