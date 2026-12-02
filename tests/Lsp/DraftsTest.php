<?php

declare(strict_types=1);

namespace App\Tests\Lsp;

use App\Lsp\Submission\Drafts;
use App\Lsp\Category\AllowedExtensionRepository;
use App\Lsp\Submission\InvalidDraftSubmissionException;
use App\Lsp\Submission\UnsupportedFileTypeException;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class DraftsTest extends KernelTestCase
{
    private string $dir;

    private RequestStack $requestStack;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/lsp-draft-' . bin2hex(random_bytes(4));
        mkdir($this->dir);

        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));
        $this->requestStack = new RequestStack([$request]);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        foreach ([...glob($this->dir . '/drafts/*') ?: [], ...glob($this->dir . '/*') ?: []] as $f) {
            is_dir($f) ? rmdir($f) : unlink($f);
        }
        rmdir($this->dir);
    }

    /**
     * The repository reads the seeded `filetypes` table, where .mmpz is allowed
     * and .exe is not.
     */
    private function storage(): Drafts
    {
        self::bootKernel();

        return new Drafts(
            self::getContainer()->get(AllowedExtensionRepository::class),
            new Filesystem(new LocalFilesystemAdapter($this->dir)),
            $this->requestStack,
        );
    }

    private function uploadedFile(string $name, string $contents): UploadedFile
    {
        $src = sys_get_temp_dir() . '/lsp-draft-src-' . bin2hex(random_bytes(4));
        file_put_contents($src, $contents);

        return new UploadedFile($src, $name, null, null, true);
    }

    private function writeDraft(string $token, string $contents): void
    {
        @mkdir($this->dir . '/drafts');
        file_put_contents($this->dir . '/drafts/' . $token, $contents);
    }

    public function testOpenStoresFileUnderRandomToken(): void
    {
        $token = $this->storage()->open($this->uploadedFile('song.mmpz', 'fake-mmpz'));

        self::assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $token);
        self::assertSame('fake-mmpz', file_get_contents($this->dir . '/drafts/' . $token));
    }

    public function testOpenRejectsUnsupportedExtension(): void
    {
        $this->expectException(UnsupportedFileTypeException::class);
        $this->storage()->open($this->uploadedFile('virus.exe', 'nope'));
    }

    public function testResumeReturnsOriginalFilename(): void
    {
        $storage = $this->storage();
        $token = $storage->open($this->uploadedFile('song.mmpz', 'x'));

        self::assertSame('song.mmpz', $storage->resume($token));
    }

    public function testResumeRejectsPathTraversal(): void
    {
        $this->expectException(InvalidDraftSubmissionException::class);
        $this->storage()->resume('../../etc/passwd');
    }

    public function testResumeRejectsPublishedUpload(): void
    {
        file_put_contents($this->dir . '/42', 'someone else\'s upload');

        $this->expectException(InvalidDraftSubmissionException::class);
        $this->storage()->resume('42');
    }

    public function testResumeRejectsDraftFromAnotherSession(): void
    {
        $token = str_repeat('a', 32);
        $this->writeDraft($token, 'someone else\'s draft');

        $this->expectException(InvalidDraftSubmissionException::class);
        $this->storage()->resume($token);
    }

    public function testResumeRejectsMissingDraft(): void
    {
        $storage = $this->storage();
        $token = $storage->open($this->uploadedFile('song.mmpz', 'x'));
        unlink($this->dir . '/drafts/' . $token);

        $this->expectException(InvalidDraftSubmissionException::class);
        $storage->resume($token);
    }

    public function testHashReturnsSha1OfDraft(): void
    {
        $token = str_repeat('b', 32);
        $this->writeDraft($token, 'hello');

        self::assertSame(sha1('hello'), $this->storage()->hash($token));
    }

    public function testPromoteToMovesDraft(): void
    {
        $token = str_repeat('c', 32);
        $this->writeDraft($token, 'payload');

        $this->storage()->promoteTo($token, '42');

        self::assertFileDoesNotExist($this->dir . '/drafts/' . $token);
        self::assertSame('payload', file_get_contents($this->dir . '/42'));
    }

    public function testPromoteToEndsTheDraft(): void
    {
        $storage = $this->storage();
        $token = $storage->open($this->uploadedFile('song.mmpz', 'x'));

        $storage->promoteTo($token, '42');
        $this->writeDraft($token, 'x');

        $this->expectException(InvalidDraftSubmissionException::class);
        $storage->resume($token);
    }
}
