<?php

declare(strict_types=1);

namespace App\Tests\Lsp;

use App\Lsp\Category\AllowedExtensionRepository;
use App\Lsp\Draft\Draft;
use App\Lsp\Draft\DraftStore;
use App\Lsp\Draft\UnsupportedFileTypeException;
use App\Lsp\Upload\UploadStorage;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class DraftStoreTest extends KernelTestCase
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
    private function store(): DraftStore
    {
        self::bootKernel();

        return new DraftStore(
            self::getContainer()->get(AllowedExtensionRepository::class),
            new UploadStorage(new Filesystem(new LocalFilesystemAdapter($this->dir))),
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
        $draft = $this->store()->open($this->uploadedFile('song.mmpz', 'fake-mmpz'));

        self::assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $draft->token);
        self::assertSame('song.mmpz', $draft->filename);
        self::assertSame(9, $draft->size);
        self::assertSame('fake-mmpz', file_get_contents($this->dir . '/drafts/' . $draft->token));
    }

    public function testOpenRejectsUnsupportedExtension(): void
    {
        $this->expectException(UnsupportedFileTypeException::class);
        $this->store()->open($this->uploadedFile('virus.exe', 'nope'));
    }

    public function testGetReturnsTheOpenedDraft(): void
    {
        $store = $this->store();
        $draft = $store->open($this->uploadedFile('song.mmpz', 'x'));

        self::assertEquals($draft, $store->get($draft->token));
    }

    public function testGetRejectsPathTraversal(): void
    {
        self::assertNull($this->store()->get('../../etc/passwd'));
    }

    public function testGetRejectsPublishedUpload(): void
    {
        file_put_contents($this->dir . '/42', 'someone else\'s upload');

        self::assertNull($this->store()->get('42'));
    }

    public function testGetRejectsDraftFromAnotherSession(): void
    {
        $token = str_repeat('a', 32);
        $this->writeDraft($token, 'someone else\'s draft');

        self::assertNull($this->store()->get($token));
    }

    public function testGetRejectsMissingDraft(): void
    {
        $store = $this->store();
        $draft = $store->open($this->uploadedFile('song.mmpz', 'x'));
        unlink($this->dir . '/drafts/' . $draft->token);

        self::assertNull($store->get($draft->token));
    }

    public function testChecksumIsSha1OfDraft(): void
    {
        $token = str_repeat('b', 32);
        $this->writeDraft($token, 'hello');

        self::assertSame(sha1('hello'), $this->store()->checksum(new Draft($token, 'song.mmpz', 5)));
    }

    public function testPublishMovesDraftToTheFile(): void
    {
        $token = str_repeat('c', 32);
        $this->writeDraft($token, 'payload');

        $this->store()->publish(new Draft($token, 'song.mmpz', 7), FileFixture::unsaved(42));

        self::assertFileDoesNotExist($this->dir . '/drafts/' . $token);
        self::assertSame('payload', file_get_contents($this->dir . '/42'));
    }

    public function testPublishEndsTheDraft(): void
    {
        $store = $this->store();
        $draft = $store->open($this->uploadedFile('song.mmpz', 'x'));

        $store->publish($draft, FileFixture::unsaved(42));
        $this->writeDraft($draft->token, 'x');

        self::assertNull($store->get($draft->token));
    }
}
