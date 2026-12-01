<?php

declare(strict_types=1);

namespace App\Tests\Lsp;

final class SubmissionCommentsTest extends AbstractLspWebTestCase
{
    private int $testFileId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->testFileId = $this->createTestFile();
    }

    protected function tearDown(): void
    {
        $this->connection->executeStatement('DELETE FROM comments WHERE user_id = (SELECT id FROM users WHERE login = :login)', ['login' => 'lsptest']);
        $this->connection->executeStatement('DELETE FROM files WHERE id = :id', ['id' => $this->testFileId]);
        parent::tearDown();
    }

    public function testOldCommentUrlRedirectsToFile(): void
    {
        $this->client->request('GET', '/lsp/comment/' . $this->testFileId);

        self::assertResponseRedirects('/lsp/' . $this->testFileId, 301);
    }

    public function testCommentRequiresLogin(): void
    {
        $this->client->request('GET', '/lsp/' . $this->testFileId);

        self::assertSelectorExists('.lsp-reply-guest');
        self::assertSelectorNotExists('form.lsp-reply');
    }

    public function testCommentFormShownWhenLoggedIn(): void
    {
        $this->logIn();
        $this->client->request('GET', '/lsp/' . $this->testFileId);

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form.lsp-reply textarea[name="comment[text]"]');
    }

    public function testCommentRejectsEmptyText(): void
    {
        $this->submitComment('');

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.lsp-reply-error', 'Please type a message');
    }

    public function testCommentRequiresCsrfToken(): void
    {
        $this->client->request('POST', '/lsp/' . $this->testFileId, ['comment' => ['text' => 'Hi']], [], [
            'PHP_AUTH_USER' => 'lsptest',
            'PHP_AUTH_PW'   => 'lsptestpass',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, (int) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM comments WHERE file_id = :id',
            ['id' => $this->testFileId],
        ));
    }

    public function testCommentRejectsTinyCcLinks(): void
    {
        $this->submitComment('Check out https://www.Tiny.cc/abc');

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.lsp-reply-error', "links to tiny.cc are not allowed");
        self::assertSelectorTextContains('textarea[name="comment[text]"]', 'https://www.Tiny.cc/abc');
        self::assertSame(0, (int) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM comments WHERE file_id = :id',
            ['id' => $this->testFileId],
        ));
    }

    public function testCommentWithHtmlEntitiesIsDecodedBeforeStorage(): void
    {
        $this->submitComment('AT&amp;T makes &lt;great&gt; music');

        self::assertResponseRedirects('/lsp/' . $this->testFileId . '#comments');

        self::assertSame('AT&T makes <great> music', $this->connection->fetchOne(
            'SELECT text FROM comments WHERE user_id = (SELECT id FROM users WHERE login = :login) ORDER BY created_at DESC LIMIT 1',
            ['login' => 'lsptest'],
        ));
    }

    public function testPrePortCommentWithDecodedEntitiesRendersCorrectly(): void
    {
        $this->connection->executeStatement(
            'INSERT INTO comments (user_id, file_id, text, created_at)
             VALUES ((SELECT id FROM users WHERE login = :login), :fid, :text, NOW())',
            ['login' => 'lsptest', 'fid' => $this->testFileId, 'text' => 'AT&T makes <great> music'],
        );

        $this->client->request('GET', '/lsp/' . $this->testFileId);

        self::assertResponseIsSuccessful();
        self::assertStringContainsString(
            'AT&amp;T makes &lt;great&gt; music',
            (string)$this->client->getResponse()->getContent(),
        );
    }

    public function testCommentsByDeletedUsersAreNotCounted(): void
    {
        $this->addComment('lsptest', 'Shown');
        $this->addComment(null, 'Orphaned');

        $this->client->request('GET', '/lsp', ['action' => 'browse', 'user' => 'lsptest']);

        self::assertSelectorTextSame('a[href="/lsp/' . $this->testFileId . '#comments"]', "1\u{a0}comment");
    }

    public function testCommentsByDeletedUsersAreNotSearched(): void
    {
        $this->addComment('lsptest', 'livecommentmarker');
        $this->addComment(null, 'orphanedcommentmarker');
        $fileLink = 'a[href="/lsp/' . $this->testFileId . '"]';

        $this->client->request('GET', '/lsp', ['search' => 'livecommentmarker', 'commentsearch' => '1']);
        self::assertSelectorExists($fileLink);

        $this->client->request('GET', '/lsp', ['search' => 'orphanedcommentmarker', 'commentsearch' => '1']);
        self::assertSelectorNotExists($fileLink);
    }

    private function submitComment(string $text): void
    {
        $this->logIn();

        $crawler = $this->client->request('GET', '/lsp/' . $this->testFileId);
        $this->client->submit($crawler->filter('form.lsp-reply')->form(['comment[text]' => $text]));
    }

    private function addComment(?string $login, string $text): void
    {
        $this->connection->executeStatement(
            'INSERT INTO comments (user_id, file_id, text, created_at)
             VALUES ((SELECT id FROM users WHERE login = :login), :fid, :text, NOW())',
            ['login' => $login, 'fid' => $this->testFileId, 'text' => $text],
        );
    }
}
