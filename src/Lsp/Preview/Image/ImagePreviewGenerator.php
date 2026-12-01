<?php

declare(strict_types=1);

namespace App\Lsp\Preview\Image;

use App\Lsp\File\File;
use Doctrine\ORM\EntityManagerInterface;
use League\Flysystem\FilesystemException;
use League\Flysystem\FilesystemOperator;
use Symfony\Component\String\Slugger\SluggerInterface;

final class ImagePreviewGenerator
{
    private const MAX_SLUG_LENGTH = 60;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ImagePreviewRepository $imagePreviews,
        private readonly WebpImageConverter $converter,
        private readonly FilesystemOperator $lspUploadsStorage,
        private readonly FilesystemOperator $lspPreviewsStorage,
        private readonly SluggerInterface $slugger,
    ) {}

    public function supports(File $file): bool
    {
        return $this->converter->supports($file->getFilename());
    }

    /**
     * A failed attempt keeps the previous preview, and a replaced preview's
     * file is deleted only once the row points at the new one.
     */
    public function generate(File $file): bool
    {
        if (!$this->supports($file)) {
            return false;
        }

        try {
            $image = $this->converter->convert($this->lspUploadsStorage->read((string) $file->getId()));
            if ($image === null) {
                return false;
            }

            $location = $this->location($file, $image->contents);
            $this->lspPreviewsStorage->write($location, $image->contents);
        } catch (FilesystemException) {
            return false;
        }

        $preview = $this->imagePreviews->findForFile($file);
        $previous = $preview?->getLocation();
        if ($preview === null) {
            $this->entityManager->persist(new ImagePreview($file, $location, $image->width, $image->height));
        } else {
            $preview->replace($location, $image->width, $image->height);
        }
        $this->entityManager->flush();

        if ($previous !== null && $previous !== $location) {
            $this->lspPreviewsStorage->delete($previous);
        }

        return true;
    }

    private function location(File $file, string $contents): string
    {
        $slug = $this->slugger->slug(pathinfo($file->getFilename(), PATHINFO_FILENAME))
            ->lower()
            ->truncate(self::MAX_SLUG_LENGTH)
            ->trim('-')
            ->toString();
        $hash = substr(hash('xxh3', $contents), 0, 8);

        return $slug === ''
            ? sprintf('%d-%s.webp', $file->getId(), $hash)
            : sprintf('%d-%s-%s.webp', $file->getId(), $slug, $hash);
    }
}
