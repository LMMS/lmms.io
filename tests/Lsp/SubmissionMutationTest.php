<?php

declare(strict_types=1);

namespace App\Tests\Lsp;

final class SubmissionMutationTest extends AbstractLspWebTestCase
{
    public function testDeleteFileRequiresLogin(): void
    {
        $fileId = $this->createTestFile();

        $this->client->request('GET', '/lsp/delete/' . $fileId);

        self::assertResponseRedirects('/lsp/login');

        $this->deleteTestFile($fileId);
    }

    public function testDeleteFileNotFound(): void
    {
        $this->client->request('GET', '/lsp/delete/999999999', [], [], [
            'PHP_AUTH_USER' => 'lsptest',
            'PHP_AUTH_PW'   => 'lsptestpass',
        ]);

        self::assertResponseStatusCodeSame(404);
    }

    public function testDeleteFileForbiddenForOtherUser(): void
    {
        $fileId = $this->createTestFile('otheruser');

        $this->client->request('GET', '/lsp/delete/' . $fileId, [], [], [
            'PHP_AUTH_USER' => 'lsptest',
            'PHP_AUTH_PW'   => 'lsptestpass',
        ]);

        self::assertResponseStatusCodeSame(403);

        $this->deleteTestFile($fileId);
    }

    public function testDeleteFileRejectsMissingCsrfToken(): void
    {
        $fileId = $this->createTestFile();

        $this->logIn();
        $this->client->request('POST', '/lsp/delete/' . $fileId);

        self::assertSame(1, (int) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM files WHERE id = :id',
            ['id' => $fileId],
        ));

        $this->deleteTestFile($fileId);
    }

    public function testEditFileRequiresLogin(): void
    {
        $fileId = $this->createTestFile();

        $this->client->request('GET', '/lsp/edit/' . $fileId);

        self::assertResponseRedirects('/lsp/login');

        $this->deleteTestFile($fileId);
    }

    public function testEditFileNotFound(): void
    {
        $this->client->request('GET', '/lsp/edit/999999999', [], [], [
            'PHP_AUTH_USER' => 'lsptest',
            'PHP_AUTH_PW'   => 'lsptestpass',
        ]);

        self::assertResponseStatusCodeSame(404);
    }

    public function testEditFileForbiddenForOtherUser(): void
    {
        $fileId = $this->createTestFile('otheruser');

        $this->client->request('GET', '/lsp/edit/' . $fileId, [], [], [
            'PHP_AUTH_USER' => 'lsptest',
            'PHP_AUTH_PW'   => 'lsptestpass',
        ]);

        self::assertResponseStatusCodeSame(403);

        $this->deleteTestFile($fileId);
    }

    public function testAddFileRequiresLogin(): void
    {
        $this->client->request('GET', '/lsp/add');

        self::assertResponseRedirects('/lsp/login');
    }

    public function testAddFileFormShownWhenLoggedIn(): void
    {
        $this->client->request('GET', '/lsp/add', [], [], [
            'PHP_AUTH_USER' => 'lsptest',
            'PHP_AUTH_PW'   => 'lsptestpass',
        ]);

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form input[name="upload[file]"]');
    }

    public function testAddFileRejectsMissingCopyrightAck(): void
    {
        $this->logIn();
        $crawler = $this->client->request('GET', '/lsp/add');
        $this->client->submit($crawler->selectButton('Continue')->form());

        self::assertResponseStatusCodeSame(422);
        self::assertAnySelectorTextContains('.invalid-feedback', 'Copyrighted content is forbidden');
    }

    public function testDownloadNotFound(): void
    {
        $this->client->request('GET', '/lsp/download/999999999');

        self::assertResponseStatusCodeSame(404);
    }

    public function testEditUpdatesMetadata(): void
    {
        $fileId = $this->createTestFile();
        [$subcategoryId, $categoryId] = $this->pickSubcategory();
        $licenseId = $this->pickLicense();

        $this->submitEdit($fileId, [
            'file_details[subcategory]' => (string) $subcategoryId,
            'file_details[license]'     => (string) $licenseId,
            'file_details[description]' => 'Updated description',
        ]);

        self::assertResponseRedirects('/lsp/' . $fileId);

        $row = $this->connection->fetchAssociative(
            'SELECT category_id, subcategory_id, license_id, description FROM files WHERE id = :id',
            ['id' => $fileId],
        );
        self::assertSame($categoryId, (int) $row['category_id']);
        self::assertSame($subcategoryId, (int) $row['subcategory_id']);
        self::assertSame($licenseId, (int) $row['license_id']);
        self::assertSame('Updated description', $row['description']);

        $this->deleteTestFile($fileId);
    }

    public function testEditPreselectsCurrentCategoryAndLicense(): void
    {
        $fileId = $this->createTestFile();
        $row = $this->connection->fetchAssociative('SELECT subcategory_id, license_id FROM files WHERE id = :id', ['id' => $fileId]);

        $this->logIn();
        $this->client->request('GET', '/lsp/edit/' . $fileId);

        self::assertSelectorExists(sprintf('select[name="file_details[subcategory]"] option[value="%d"][selected]', $row['subcategory_id']));
        self::assertSelectorExists(sprintf('select[name="file_details[license]"] option[value="%d"][selected]', $row['license_id']));

        $this->deleteTestFile($fileId);
    }

    public function testEditRejectsCategoryForAnotherFileType(): void
    {
        $fileId = $this->createTestFile();
        [$imageSubcategoryId] = $this->pickSubcategory('.png');

        $this->logIn();
        $form = $this->client->request('GET', '/lsp/edit/' . $fileId)->selectButton('Save changes')->form();
        $form->disableValidation();
        $form['file_details[subcategory]'] = (string) $imageSubcategoryId;
        $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', 'Please choose a category from the list');
        self::assertNotSame($imageSubcategoryId, (int) $this->connection->fetchOne('SELECT subcategory_id FROM files WHERE id = :id', ['id' => $fileId]));

        $this->deleteTestFile($fileId);
    }

    public function testEditRejectsTinyCcLinksInDescription(): void
    {
        $fileId = $this->createTestFile();

        $this->submitEdit($fileId, ['file_details[description]' => 'Full version at tiny.cc/xyz']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', "links to tiny.cc are not allowed");
        self::assertNotSame('Full version at tiny.cc/xyz', $this->connection->fetchOne(
            'SELECT description FROM files WHERE id = :id',
            ['id' => $fileId],
        ));

        $this->deleteTestFile($fileId);
    }

    public function testDeleteRemovesOwnedFile(): void
    {
        $fileId = $this->createTestFile();

        $this->logIn();
        $this->deleteFile($fileId);

        self::assertResponseRedirects('/lsp');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Deleted lsptest-fixture-');

        $count = (int) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM files WHERE id = :id',
            ['id' => $fileId],
        );
        self::assertSame(0, $count);
    }

    public function testDeleteAlsoRemovesCommentsAndRatings(): void
    {
        $fileId = $this->createTestFile();
        $userId = (int) $this->connection->fetchOne(
            'SELECT id FROM users WHERE login = :login',
            ['login' => 'lsptest'],
        );
        $this->connection->executeStatement(
            'INSERT INTO comments (user_id, file_id, text, created_at) VALUES (:uid, :fid, :text, NOW())',
            ['uid' => $userId, 'fid' => $fileId, 'text' => 'hi'],
        );
        $this->connection->executeStatement(
            'INSERT INTO ratings (file_id, user_id, stars) VALUES (:fid, :uid, 3)',
            ['fid' => $fileId, 'uid' => $userId],
        );

        $this->logIn();
        $this->deleteFile($fileId);

        self::assertSame(0, (int) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM comments WHERE file_id = :id',
            ['id' => $fileId],
        ));
        self::assertSame(0, (int) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM ratings WHERE file_id = :id',
            ['id' => $fileId],
        ));
    }

    /**
     * @param array<string, string> $values
     */
    private function submitEdit(int $fileId, array $values): void
    {
        $this->logIn();
        $crawler = $this->client->request('GET', '/lsp/edit/' . $fileId);
        $this->client->submit($crawler->selectButton('Save changes')->form($values));
    }
}
