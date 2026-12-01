<?php

declare(strict_types=1);

namespace App\Tests\Lsp;

use League\Flysystem\FilesystemOperator;

final class SubmissionUploadTest extends AbstractLspWebTestCase
{
    private string $uploadDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->uploadDir = sys_get_temp_dir() . '/lsp-upload-' . bin2hex(random_bytes(4));
        mkdir($this->uploadDir);
        $this->logIn();
    }

    protected function tearDown(): void
    {
        foreach (glob($this->uploadDir . '/*') ?: [] as $f) {
            unlink($f);
        }
        rmdir($this->uploadDir);

        parent::tearDown();
    }

    public function testFullUploadFlowCreatesFileAndPromotesBlob(): void
    {
        $contents = gzencode('<?xml version="1.0"?><lmms-project creatorversion="1.2.2" type="song"/>');

        $this->upload('fixture-upload.mmpz', $contents);

        self::assertResponseRedirects();
        $detailsUrl = (string) $this->client->getResponse()->headers->get('Location');
        self::assertMatchesRegularExpression('#^/lsp/add/[0-9a-f]{32}$#', $detailsUrl);
        $draft = 'drafts/' . basename($detailsUrl);
        self::assertTrue($this->uploads()->fileExists($draft));

        [$pair] = $this->pickCategoryPair();
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('.lsp-form-file', 'fixture-upload.mmpz');

        $this->client->submit($crawler->selectButton('Publish')->form([
            'file_details[category]'    => $pair,
            'file_details[license]'     => $this->pickLicenseName(),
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

        $this->client->request('GET', $detailsUrl);
        self::assertResponseStatusCodeSame(400);

        $this->client->request('GET', '/lsp/download/' . $newId);
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Disposition', 'attachment; filename=fixture-upload.mmpz');
        self::assertResponseHeaderSame('Content-Length', (string) strlen($contents));
        self::assertSame($contents, $this->client->getInternalResponse()->getContent());

        $this->uploads()->delete((string) $newId);
        $this->deleteTestFile($newId);
    }

    public function testUploadRejectsUnsupportedExtension(): void
    {
        $this->upload('evil.exe', 'malicious');

        self::assertResponseStatusCodeSame(422);
        self::assertAnySelectorTextContains('.invalid-feedback', 'File type .exe is not permitted');
    }

    public function testDetailsRejectDraftFromAnotherSession(): void
    {
        $this->client->request('GET', '/lsp/add/' . bin2hex(random_bytes(16)));

        self::assertResponseStatusCodeSame(400);
    }

    private function upload(string $filename, string $contents): void
    {
        $path = $this->uploadDir . '/' . $filename;
        file_put_contents($path, $contents);

        $form = $this->client->request('GET', '/lsp/add')->selectButton('Continue')->form();
        $form['upload[file]']->upload($path);
        $form['upload[nocopyright]']->tick();
        $this->client->submit($form);
    }

    private function uploads(): FilesystemOperator
    {
        return self::getContainer()->get('lsp.uploads.storage');
    }
}
