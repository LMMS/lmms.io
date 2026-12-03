<?php

declare(strict_types=1);

namespace App\Tests\Lsp;

use League\Flysystem\FilesystemOperator;

final class UploadTest extends AbstractLspWebTestCase
{
    private string $uploadDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->uploadDir = sys_get_temp_dir() . '/lsp-upload-' . bin2hex(random_bytes(4));
        mkdir($this->uploadDir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->uploadDir . '/*') ?: [] as $f) {
            unlink($f);
        }
        rmdir($this->uploadDir);

        parent::tearDown();
    }

    public function testUploadRequiresLogin(): void
    {
        $this->client->request('GET', '/lsp/new');

        self::assertResponseRedirects('/lsp/login');
    }

    public function testUploadFormShownWhenLoggedIn(): void
    {
        $this->logIn();
        $this->client->request('GET', '/lsp/new');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form input[name="upload[file]"]');
    }

    public function testUploadRejectsMissingCopyrightAck(): void
    {
        $this->logIn();
        $crawler = $this->client->request('GET', '/lsp/new');
        $this->client->submit($crawler->selectButton('Continue')->form());

        self::assertResponseStatusCodeSame(422);
        self::assertAnySelectorTextContains('.invalid-feedback', 'Copyrighted content is forbidden');
    }

    public function testFullUploadFlowCreatesFileAndPromotesBlob(): void
    {
        $contents = ProjectAnalyzerTest::qCompress('<?xml version="1.0"?><lmms-project creatorversion="1.2.2" type="song"/>');

        $this->upload('fixture-upload.mmpz', $contents);

        self::assertResponseRedirects();
        $detailsUrl = (string) $this->client->getResponse()->headers->get('Location');
        self::assertMatchesRegularExpression('#^/lsp/drafts/[0-9a-f]{32}$#', $detailsUrl);
        $draft = 'drafts/' . basename($detailsUrl);
        self::assertTrue($this->uploads()->fileExists($draft));

        [$subcategoryId] = $this->pickSubcategory();
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('.lsp-form-file', 'fixture-upload.mmpz');

        $this->client->submit($crawler->selectButton('Publish')->form([
            'file_details[subcategory]' => (string) $subcategoryId,
            'file_details[license]'     => (string) $this->pickLicense(),
            'file_details[description]' => 'e2e test upload',
        ]));

        self::assertResponseRedirects();
        $location = (string) $this->client->getResponse()->headers->get('Location');
        self::assertMatchesRegularExpression('#^/lsp/\d+$#', $location);
        $newId = (int) substr($location, strrpos($location, '/') + 1);

        $row = $this->connection->fetchAssociative(
            'SELECT filename, description, size, hash FROM files WHERE id = :id',
            ['id' => $newId],
        );
        self::assertNotFalse($row);
        self::assertSame('fixture-upload.mmpz', $row['filename']);
        self::assertSame('e2e test upload', $row['description']);
        self::assertSame(strlen($contents), (int) $row['size']);
        self::assertSame(sha1($contents), $row['hash']);

        self::assertTrue($this->uploads()->fileExists((string) $newId));
        self::assertFalse($this->uploads()->fileExists($draft));

        self::assertSame(
            ['lmms_version' => '1.2.2', 'renderability' => 'complete', 'render_issues' => '[]'],
            $this->connection->fetchAssociative('SELECT lmms_version, renderability, render_issues FROM project_analyses WHERE file_id = :id', ['id' => $newId]),
        );
        $this->client->request('GET', $location);
        self::assertSelectorTextContains('.lsp-project-version', '1.2.2');

        $this->client->request('GET', $detailsUrl);
        self::assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/lsp/' . $newId . '/download');
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Disposition', 'attachment; filename=fixture-upload.mmpz');
        self::assertResponseHeaderSame('Content-Length', (string) strlen($contents));
        self::assertSame($contents, $this->client->getInternalResponse()->getContent());

        $this->client->request('GET', '/lsp/web_resources.php', ['download' => 'resource', 'id' => sha1($contents)]);
        self::assertResponseIsSuccessful();
        self::assertSame($contents, $this->client->getInternalResponse()->getContent());
        self::assertSame(1, (int) $this->connection->fetchOne('SELECT downloads FROM files WHERE id = :id', ['id' => $newId]));

        $this->uploads()->delete((string) $newId);
        $this->deleteTestFile($newId);
    }

    public function testImageUploadGetsAPreviewThatDeletionRemoves(): void
    {
        $image = imagecreatetruecolor(2400, 1600);
        ob_start();
        imagepng($image);
        $this->upload('artwork.png', (string) ob_get_clean());

        $crawler = $this->client->followRedirect();
        $this->client->submit($crawler->selectButton('Publish')->form([
            'file_details[subcategory]' => (string) $this->pickSubcategory('.png')[0],
            'file_details[license]'     => (string) $this->pickLicense(),
        ]));
        $location = (string) $this->client->getResponse()->headers->get('Location');
        $fileId = (int) substr($location, strrpos($location, '/') + 1);

        $preview = $this->connection->fetchAssociative(
            'SELECT location, width, height FROM previews WHERE file_id = :id AND kind = \'image\'',
            ['id' => $fileId],
        );
        self::assertSame(['width' => 1200, 'height' => 800], array_diff_key($preview, ['location' => 0]));
        self::assertMatchesRegularExpression('/^' . $fileId . '-artwork-[0-9a-f]{8}\.webp$/', $preview['location']);
        self::assertTrue($this->previewStorage()->fileExists($preview['location']));

        $this->client->request('GET', '/lsp/' . $fileId);
        self::assertSelectorExists(sprintf('img[src="/media/lsp-previews/%s"][width="1200"][height="800"][alt="artwork"]', $preview['location']));

        $this->client->request('GET', '/lsp');
        self::assertSelectorExists(sprintf('.lsp-post-media img[src="/media/lsp-previews/%s"][loading="lazy"]', $preview['location']));

        $this->deleteFile($fileId);

        self::assertFalse($this->previewStorage()->fileExists($preview['location']));
        self::assertFalse($this->uploads()->fileExists((string) $fileId));
        self::assertSame(0, (int) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM previews WHERE file_id = :id',
            ['id' => $fileId],
        ));
    }

    public function testUploadRejectsUnsupportedExtension(): void
    {
        $this->upload('evil.exe', 'malicious');

        self::assertResponseStatusCodeSame(422);
        self::assertAnySelectorTextContains('.invalid-feedback', 'File type .exe is not permitted');
    }

    public function testDetailsRejectDraftFromAnotherSession(): void
    {
        $this->logIn();
        $this->client->request('GET', '/lsp/drafts/' . bin2hex(random_bytes(16)));

        self::assertResponseStatusCodeSame(404);
    }

    private function upload(string $filename, string $contents): void
    {
        $path = $this->uploadDir . '/' . $filename;
        file_put_contents($path, $contents);

        $this->logIn();
        $form = $this->client->request('GET', '/lsp/new')->selectButton('Continue')->form();
        $form['upload[file]']->upload($path);
        $form['upload[nocopyright]']->tick();
        $this->client->submit($form);
    }

    private function uploads(): FilesystemOperator
    {
        return self::getContainer()->get('lsp.uploads.storage');
    }

    private function previewStorage(): FilesystemOperator
    {
        return self::getContainer()->get('lsp.previews.storage');
    }
}
