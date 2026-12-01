<?php

declare(strict_types=1);

namespace App\Lsp\Preview;

use App\Lsp\File\File;
use App\Lsp\Preview\Image\ImagePreview;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PreviewRepository::class)]
#[ORM\Table(name: 'previews')]
#[ORM\UniqueConstraint(columns: ['file_id', 'kind'])]
#[ORM\InheritanceType('SINGLE_TABLE')]
#[ORM\DiscriminatorColumn(name: 'kind', type: 'string', length: 10)]
#[ORM\DiscriminatorMap(['image' => ImagePreview::class])]
abstract class Preview
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private File $file,
        #[ORM\Column]
        protected string $location,
    ) {}

    public function getFile(): File
    {
        return $this->file;
    }

    public function getLocation(): string
    {
        return $this->location;
    }
}
