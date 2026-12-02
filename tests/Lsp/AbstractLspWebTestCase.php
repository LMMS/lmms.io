<?php

declare(strict_types=1);

namespace App\Tests\Lsp;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class AbstractLspWebTestCase extends WebTestCase
{
    private const TEST_LOGINS = ['lsptest', 'otheruser'];

    protected KernelBrowser $client;
    protected Connection $connection;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->connection = $this->client->getContainer()->get(Connection::class);

        $this->removeTestUsers();
        $this->connection->executeStatement(
            'INSERT INTO users (login, password, realname, is_admin) VALUES (:login, :sha1, :realname, 0)',
            ['login' => 'lsptest', 'sha1' => sha1('lsptestpass'), 'realname' => 'LSP Test'],
        );
        $this->connection->executeStatement(
            'INSERT INTO users (login, password, realname, is_admin) VALUES (:login, :sha1, :realname, 0)',
            ['login' => 'otheruser', 'sha1' => sha1('otheruserpass'), 'realname' => 'Other User'],
        );
    }

    protected function tearDown(): void
    {
        $this->removeTestUsers();
        parent::tearDown();
    }

    // Deleting a user would only unset the author of their files, comments and ratings
    private function removeTestUsers(): void
    {
        $logins = ['logins' => self::TEST_LOGINS];
        $types  = ['logins' => ArrayParameterType::STRING];
        $userIds = 'SELECT id FROM users WHERE login IN (:logins)';

        foreach (['comments', 'ratings', 'files'] as $table) {
            $this->connection->executeStatement("DELETE FROM $table WHERE user_id IN ($userIds)", $logins, $types);
        }
        $this->connection->executeStatement('DELETE FROM users WHERE login IN (:logins)', $logins, $types);
    }

    protected function setSessionCaptcha(string $code): void
    {
        $this->client->request('GET', '/lsp/register');
        $session = $this->client->getRequest()->getSession();
        $session->set('captcha', $code);
        $session->save();
        $this->client->getCookieJar()->set(new Cookie($session->getName(), $session->getId()));
    }

    protected function createTestFile(string $ownerLogin = 'lsptest'): int
    {
        $userId = (int) $this->connection->fetchOne(
            'SELECT id FROM users WHERE login = :login',
            ['login' => $ownerLogin],
        );
        $categoryId = (int) $this->connection->fetchOne('SELECT id FROM categories LIMIT 1');
        $subcategoryId = (int) $this->connection->fetchOne(
            'SELECT id FROM subcategories WHERE category_id = :cat LIMIT 1',
            ['cat' => $categoryId],
        );
        $licenseId = (int) $this->connection->fetchOne('SELECT id FROM licenses LIMIT 1');

        $this->connection->executeStatement(
            'INSERT INTO files (filename, user_id, created_at, updated_at, category_id, subcategory_id, license_id, description, size, hash)
             VALUES (:fn, :uid, NOW(), NOW(), :cat, :sub, :lic, :desc, 0, :hash)',
            [
                'fn'   => 'lsptest-fixture-' . uniqid() . '.mmpz',
                'uid'  => $userId,
                'cat'  => $categoryId,
                'sub'  => $subcategoryId,
                'lic'  => $licenseId,
                'desc' => '',
                'hash' => 'lsptestfixturehash-' . uniqid(),
            ],
        );

        return (int) $this->connection->lastInsertId();
    }

    protected function deleteTestFile(int $fileId): void
    {
        $this->connection->executeStatement('DELETE FROM files WHERE id = :id', ['id' => $fileId]);
    }

    /**
     * @return array{0: int, 1: int} {subcategoryId, categoryId}
     */
    protected function pickSubcategory(string $extension = '.mmpz'): array
    {
        $row = $this->connection->fetchAssociative(
            'SELECT subcategories.id AS sid, categories.id AS cid
             FROM filetypes
             INNER JOIN categories ON categories.id = filetypes.category_id
             INNER JOIN subcategories ON subcategories.category_id = categories.id
             WHERE filetypes.extension = :ext
             LIMIT 1',
            ['ext' => $extension],
        );

        return [(int) $row['sid'], (int) $row['cid']];
    }

    protected function logIn(string $login = 'lsptest', string $password = 'lsptestpass'): void
    {
        $this->client->setServerParameter('PHP_AUTH_USER', $login);
        $this->client->setServerParameter('PHP_AUTH_PW', $password);
    }

    protected function rateFile(int $fileId, int $stars): void
    {
        $crawler = $this->client->request('GET', '/lsp/' . $fileId);
        $this->client->submit($crawler->filter(sprintf('.lsp-stars button[formaction$="/%d"]', $stars))->form());
    }

    protected function deleteFile(int $fileId): void
    {
        $crawler = $this->client->request('GET', '/lsp/delete/' . $fileId);
        $this->client->submit($crawler->selectButton('Delete forever')->form());
    }

    protected function pickLicense(): int
    {
        return (int) $this->connection->fetchOne('SELECT id FROM licenses ORDER BY id DESC LIMIT 1');
    }
}
