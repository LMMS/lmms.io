<?php

declare(strict_types=1);

namespace App\Lsp\Preview\Image;

use App\Lsp\File\File;
use App\Lsp\Preview\Preview;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ImagePreviewRepository::class)]
class ImagePreview extends Preview
{
    public function __construct(
        File $file,
        string $location,
        #[ORM\Column(nullable: true)]
        private int $width,
        #[ORM\Column(nullable: true)]
        private int $height,
    ) {
        parent::__construct($file, $location);
    }

    public function getWidth(): int
    {
        return $this->width;
    }

    public function getHeight(): int
    {
        return $this->height;
    }

    public function replace(string $location, int $width, int $height): void
    {
        $this->location = $location;
        $this->width  = $width;
        $this->height = $height;
    }
}
