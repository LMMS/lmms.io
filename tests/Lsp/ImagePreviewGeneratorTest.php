<?php

declare(strict_types=1);

namespace App\Tests\Lsp;

use App\Lsp\File\File;
use App\Lsp\Preview\Image\GenerateImagePreview;
use App\Lsp\Preview\Image\ImagePreview;
use App\Lsp\Preview\Image\ImagePreviewGenerator;
use App\Lsp\Preview\Image\ImagePreviewRepository;
use App\Lsp\Preview\PreviewStorage;
use Doctrine\ORM\EntityManagerInterface;
use League\Flysystem\FilesystemOperator;
use Symfony\Component\Messenger\MessageBusInterface;

final class ImagePreviewGeneratorTest extends AbstractLspWebTestCase
{
    private ImagePreviewGenerator $previews;
    /** @var list<int> */
    private array $fileIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->previews = self::getContainer()->get(ImagePreviewGenerator::class);
    }

    protected function tearDown(): void
    {
        foreach ($this->fileIds as $id) {
            $preview = $this->connection->fetchOne('SELECT location FROM previews WHERE file_id = :id', ['id' => $id]);
            if (is_string($preview)) {
                $this->previewStorage()->delete($preview);
            }
            $this->uploads()->delete((string) $id);
        }
        parent::tearDown();
    }

    private function uploads(): FilesystemOperator
    {
        return self::getContainer()->get('lsp.uploads.storage');
    }

    private function previewStorage(): FilesystemOperator
    {
        return self::getContainer()->get('lsp.previews.storage');
    }

    private function file(string $filename = 'art.png', ?string $upload = null): File
    {
        $id = $this->createTestFile();
        $this->fileIds[] = $id;
        $this->connection->executeStatement('UPDATE files SET filename = :fn WHERE id = :id', ['fn' => $filename, 'id' => $id]);
        if ($upload !== null) {
            $this->uploads()->write((string) $id, $upload);
        }

        return self::getContainer()->get(EntityManagerInterface::class)->find(File::class, $id);
    }

    private function preview(File $file): ?ImagePreview
    {
        return self::getContainer()->get(ImagePreviewRepository::class)->findForFile($file);
    }

    private function png(int $width, int $height): string
    {
        $im = imagecreatetruecolor($width, $height);
        imagefill($im, 0, 0, imagecolorallocate($im, 200, 100, 50));
        ob_start();
        imagepng($im);

        return (string) ob_get_clean();
    }

    public function testStoresAReadyPreview(): void
    {
        $file = $this->file('art.png', $this->png(2400, 1600));

        self::assertTrue($this->previews->generate($file));

        $preview = $this->preview($file);
        self::assertSame([1200, 800], [$preview->getWidth(), $preview->getHeight()]);
        self::assertMatchesRegularExpression('/^' . $file->getId() . '-art-[0-9a-f]{8}\.webp$/', $preview->getLocation());
        self::assertTrue($this->previewStorage()->fileExists($preview->getLocation()));
    }

    public function testLocationIsASlugOfTheFilename(): void
    {
        $file = $this->file('../../Été Sunset!! (final).png', $this->png(40, 30));

        $this->previews->generate($file);

        self::assertMatchesRegularExpression('/^\d+-ete-sunset-final-[0-9a-f]{8}\.webp$/', $this->preview($file)->getLocation());
    }

    public function testLocationWithoutAUsableNameIsJustIdAndHash(): void
    {
        $file = $this->file('!!!.png', $this->png(40, 30));

        $this->previews->generate($file);

        self::assertMatchesRegularExpression('/^\d+-[0-9a-f]{8}\.webp$/', $this->preview($file)->getLocation());
    }

    public function testRegeneratingTheSameImageKeepsItsUrl(): void
    {
        $file = $this->file('art.png', $this->png(400, 300));

        $this->previews->generate($file);
        $first = $this->preview($file)->getLocation();
        $this->previews->generate($file);

        self::assertSame($first, $this->preview($file)->getLocation());
        self::assertTrue($this->previewStorage()->fileExists($first));
    }

    public function testSkipsFilesThatAreNotImages(): void
    {
        $file = $this->file('song.mmpz', 'not an image');

        self::assertFalse($this->previews->generate($file));
        self::assertNull($this->preview($file));
    }

    public function testMissingUploadStoresNoPreview(): void
    {
        $file = $this->file();

        self::assertFalse($this->previews->generate($file));
        self::assertNull($this->preview($file));
    }

    public function testFailedRegenerationKeepsTheOldPreview(): void
    {
        $file = $this->file('art.png', $this->png(400, 300));
        $this->previews->generate($file);
        $location = $this->preview($file)->getLocation();

        $this->uploads()->write((string) $file->getId(), 'corrupted');

        self::assertFalse($this->previews->generate($file));
        self::assertSame($location, $this->preview($file)->getLocation());
        self::assertTrue($this->previewStorage()->fileExists($location));
    }

    public function testDeleteRemovesOnlyThatPreview(): void
    {
        $file = $this->file('art.png', $this->png(400, 300));
        $other = $this->file('other.png', $this->png(300, 200));
        $this->previews->generate($file);
        $this->previews->generate($other);

        self::getContainer()->get(PreviewStorage::class)->delete($this->preview($file)->getLocation());

        self::assertFalse($this->previewStorage()->fileExists($this->preview($file)->getLocation()));
        self::assertTrue($this->previewStorage()->fileExists($this->preview($other)->getLocation()));
    }

    public function testDispatchSkipsFilesThatAlreadyHaveAPreview(): void
    {
        $file = $this->file('art.png', $this->png(400, 300));
        $bus = self::getContainer()->get(MessageBusInterface::class);
        $bus->dispatch(new GenerateImagePreview($file->getId()));
        $location = $this->preview($file)->getLocation();

        $this->uploads()->write((string) $file->getId(), $this->png(300, 200));
        $bus->dispatch(new GenerateImagePreview($file->getId()));
        self::assertSame($location, $this->preview($file)->getLocation());

        $bus->dispatch(new GenerateImagePreview($file->getId(), force: true));
        self::assertNotSame($location, $this->preview($file)->getLocation());
        self::assertSame(300, $this->preview($file)->getWidth());
    }

    public function testDispatchForADeletedFileDoesNothing(): void
    {
        self::getContainer()->get(MessageBusInterface::class)->dispatch(new GenerateImagePreview(PHP_INT_MAX));

        self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM previews WHERE file_id = :id', ['id' => PHP_INT_MAX]));
    }
}
