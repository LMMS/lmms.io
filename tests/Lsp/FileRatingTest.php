<?php

declare(strict_types=1);

namespace App\Tests\Lsp;

final class FileRatingTest extends AbstractLspWebTestCase
{
    public function testRatingRequiresLogin(): void
    {
        $fileId = $this->createTestFile('otheruser');

        $this->client->request('POST', '/lsp/' . $fileId . '/rating', ['_method' => 'PUT', 'stars' => 5]);

        self::assertResponseRedirects('/lsp/login');

        $this->deleteTestFile($fileId);
    }

    public function testRatingRedirectsToShowPage(): void
    {
        $fileId = $this->createTestFile('otheruser');

        $this->logIn();
        $this->rateFile($fileId, 5);

        self::assertResponseRedirects('/lsp/' . $fileId);

        $this->deleteTestFile($fileId);
    }

    public function testRatingPersistsForNonOwner(): void
    {
        $fileId = $this->createTestFile('otheruser');

        $this->logIn();
        $this->rateFile($fileId, 4);

        self::assertSame(4, $this->storedStars($fileId));

        $this->deleteTestFile($fileId);
    }

    public function testReRatingUpdatesInPlace(): void
    {
        $fileId = $this->createTestFile('otheruser');

        $this->logIn();
        $this->rateFile($fileId, 2);
        $this->rateFile($fileId, 5);

        $rows = $this->connection->fetchAllAssociative(
            'SELECT stars FROM ratings WHERE file_id = :fid
             AND user_id = (SELECT id FROM users WHERE login = :login)',
            ['fid' => $fileId, 'login' => 'lsptest'],
        );
        self::assertCount(1, $rows);
        self::assertSame(5, (int) $rows[0]['stars']);

        $this->deleteTestFile($fileId);
    }

    public function testOwnerCannotRateOwnFile(): void
    {
        $fileId = $this->createTestFile('lsptest');

        $this->logIn();
        $crawler = $this->client->request('GET', '/lsp/' . $fileId);
        self::assertSelectorNotExists('.lsp-stars button');

        $this->client->request('POST', '/lsp/' . $fileId . '/rating', [
            '_method' => 'PUT',
            '_token'  => $crawler->filter('.lsp-stars input[name="_token"]')->attr('value'),
            'stars'   => 5,
        ]);

        self::assertResponseStatusCodeSame(403);
        self::assertSame(0, $this->ratingCount($fileId));

        $this->deleteTestFile($fileId);
    }

    public function testRatingRequiresCsrfToken(): void
    {
        $fileId = $this->createTestFile('otheruser');

        $this->logIn();
        $this->client->request('POST', '/lsp/' . $fileId . '/rating', ['_method' => 'PUT', 'stars' => 5]);

        self::assertSame(0, $this->ratingCount($fileId));

        $this->deleteTestFile($fileId);
    }

    public function testRatingRejectsGet(): void
    {
        $fileId = $this->createTestFile('otheruser');

        $this->logIn();
        $this->client->request('GET', '/lsp/' . $fileId . '/rating');

        self::assertResponseStatusCodeSame(405);
        self::assertSame(0, $this->ratingCount($fileId));

        $this->deleteTestFile($fileId);
    }

    public function testInvalidStarValueIsNotPersisted(): void
    {
        $fileId = $this->createTestFile('otheruser');

        $this->logIn();
        $crawler = $this->client->request('GET', '/lsp/' . $fileId);
        $this->client->request('POST', '/lsp/' . $fileId . '/rating', [
            '_method' => 'PUT',
            '_token'  => $crawler->filter('.lsp-stars input[name="_token"]')->attr('value'),
            'stars'   => 9,
        ]);

        self::assertResponseStatusCodeSame(400);
        self::assertSame(0, $this->ratingCount($fileId));

        $this->deleteTestFile($fileId);
    }

    private function storedStars(int $fileId): int
    {
        return (int) $this->connection->fetchOne(
            'SELECT stars FROM ratings WHERE file_id = :fid
             AND user_id = (SELECT id FROM users WHERE login = :login)',
            ['fid' => $fileId, 'login' => 'lsptest'],
        );
    }

    private function ratingCount(int $fileId): int
    {
        return (int) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM ratings WHERE file_id = :fid',
            ['fid' => $fileId],
        );
    }
}
