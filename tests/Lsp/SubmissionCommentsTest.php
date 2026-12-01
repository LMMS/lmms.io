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

    public function testCommentRequiresLogin(): void
    {
        $this->client->request('GET', '/lsp/comment/1');

        self::assertResponseRedirects('/lsp/login');
    }

    public function testCommentFormShownWhenLoggedIn(): void
    {
        $this->client->request('GET', '/lsp/comment/' . $this->testFileId, [], [], [
            'PHP_AUTH_USER' => 'lsptest',
            'PHP_AUTH_PW'   => 'lsptestpass',
        ]);

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form textarea[name="text"]');
    }

    public function testCommentRejectsEmptyText(): void
    {
        $this->client->request('POST', '/lsp/comment/' . $this->testFileId, ['addcomment' => 'Comment', 'text' => ''], [], [
            'PHP_AUTH_USER' => 'lsptest',
            'PHP_AUTH_PW'   => 'lsptestpass',
        ]);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.alert-danger', 'Please type a message');
    }

    public function testCommentWithHtmlEntitiesIsDecodedBeforeStorage(): void
    {
        $this->client->request('POST', '/lsp/comment/' . $this->testFileId, [
            'addcomment' => 'Comment',
            'text'       => 'AT&amp;T makes &lt;great&gt; music',
        ], [], ['PHP_AUTH_USER' => 'lsptest', 'PHP_AUTH_PW' => 'lsptestpass']);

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

    private function addComment(?string $login, string $text): void
    {
        $this->connection->executeStatement(
            'INSERT INTO comments (user_id, file_id, text, created_at)
             VALUES ((SELECT id FROM users WHERE login = :login), :fid, :text, NOW())',
            ['login' => $login, 'fid' => $this->testFileId, 'text' => $text],
        );
    }
}
