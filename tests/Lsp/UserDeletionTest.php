<?php

declare(strict_types=1);

namespace App\Tests\Lsp;

final class UserDeletionTest extends AbstractLspWebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->connection->executeStatement("UPDATE users SET is_admin = 1 WHERE login = 'otheruser'");
    }

    public function testNonAdminCannotDelete(): void
    {
        $this->logIn();
        $this->client->request('POST', '/lsp/users/otheruser', ['_method' => 'DELETE', 'confirmation' => 'otheruser']);

        self::assertResponseRedirects('/lsp/login');
        self::assertSame(1, $this->countUsers('otheruser'));
    }

    public function testRejectsMissingCsrfToken(): void
    {
        $this->logIn('otheruser', 'otheruserpass');
        $this->client->request('POST', '/lsp/users/lsptest', ['_method' => 'DELETE']);

        self::assertResponseRedirects('/lsp/login');
        self::assertSame(1, $this->countUsers('lsptest'));
    }

    public function testAdminsCannotBeDeleted(): void
    {
        $this->submitDeleteFrom('/lsp?action=browse&user=lsptest', 'otheruser');

        self::assertResponseStatusCodeSame(403);
        self::assertSame(1, $this->countUsers('otheruser'));
    }

    public function testRejectsMismatchedTypedLogin(): void
    {
        $this->submitDeleteFrom('/lsp?action=browse&user=lsptest', 'lsptest', 'lsptes');

        self::assertResponseRedirects('/lsp?action=browse&user=lsptest');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-danger', 'does not match');
        self::assertSame(1, $this->countUsers('lsptest'));
    }

    public function testDeletesUserAndEverythingTheyUploaded(): void
    {
        $ownFile = $this->createTestFile();
        $othersFile = $this->createTestFile('otheruser');
        $userId = $this->userId('lsptest');
        $otherId = $this->userId('otheruser');

        foreach ([[$userId, $othersFile], [$otherId, $ownFile]] as [$uid, $fid]) {
            $this->connection->executeStatement(
                'INSERT INTO comments (user_id, file_id, text, created_at) VALUES (:uid, :fid, :text, NOW())',
                ['uid' => $uid, 'fid' => $fid, 'text' => 'hi'],
            );
            $this->connection->executeStatement(
                'INSERT INTO ratings (file_id, user_id, stars) VALUES (:fid, :uid, 3)',
                ['fid' => $fid, 'uid' => $uid],
            );
        }

        $this->submitDeleteFrom('/lsp?action=browse&user=lsptest', 'lsptest');

        self::assertResponseRedirects('/lsp');
        self::assertSame(0, $this->countUsers('lsptest'));
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM files WHERE id = :id', ['id' => $ownFile]));
        foreach (['comments', 'ratings'] as $table) {
            self::assertSame(0, (int) $this->connection->fetchOne(
                "SELECT COUNT(*) FROM $table WHERE user_id = :uid OR file_id = :fid",
                ['uid' => $userId, 'fid' => $ownFile],
            ));
        }
        self::assertSame(1, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM files WHERE id = :id', ['id' => $othersFile]));

        $this->deleteTestFile($othersFile);
    }

    private function submitDeleteFrom(string $page, string $login, ?string $typed = null): void
    {
        $this->logIn('otheruser', 'otheruserpass');
        $token = $this->client->request('GET', $page)->filter('form[action^="/lsp/users/"] input[name=_token]')->attr('value');
        $this->client->request('POST', '/lsp/users/' . $login, [
            '_method'      => 'DELETE',
            '_token'       => $token,
            'confirmation' => $typed ?? $login,
        ]);
    }

    private function userId(string $login): int
    {
        return (int) $this->connection->fetchOne('SELECT id FROM users WHERE login = :login', ['login' => $login]);
    }

    private function countUsers(string $login): int
    {
        return (int) $this->connection->fetchOne('SELECT COUNT(*) FROM users WHERE login = :login', ['login' => $login]);
    }
}
