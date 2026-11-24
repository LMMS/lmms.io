<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Security\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserProviderInterface;

final class UserProviderTest extends KernelTestCase
{
    private Connection $connection;
    private UserProviderInterface $provider;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->connection = self::getContainer()->get(Connection::class);
        $this->provider = self::getContainer()->get('security.user.provider.concrete.lsp_users');

        $this->connection->executeStatement('DELETE FROM users WHERE login = :login', ['login' => 'testuser']);
        $this->connection->executeStatement(
            'INSERT INTO users (login, password, realname, is_admin, loginFailureCount) VALUES (:login, :sha1, :realname, 0, 0)',
            [
                'login' => 'testuser',
                'sha1' => sha1('secret'),
                'realname' => 'Test User',
            ],
        );
    }

    protected function tearDown(): void
    {
        $this->connection->executeStatement('DELETE FROM users WHERE login = :login', ['login' => 'testuser']);
        parent::tearDown();
    }

    public function testLoadByIdentifierReturnsUser(): void
    {
        $user = $this->provider->loadUserByIdentifier('testuser');

        self::assertInstanceOf(User::class, $user);
        self::assertSame('testuser', $user->getUserIdentifier());
        self::assertContains('ROLE_USER', $user->getRoles());
    }

    public function testLoadByIdentifierIsCaseInsensitive(): void
    {
        $user = $this->provider->loadUserByIdentifier('TESTUSER');

        self::assertSame('testuser', $user->getUserIdentifier());
    }

    public function testLoadByIdentifierThrowsForUnknownUser(): void
    {
        $this->expectException(UserNotFoundException::class);
        $this->provider->loadUserByIdentifier('nobody');
    }

    public function testRefreshUser(): void
    {
        $user = $this->provider->loadUserByIdentifier('testuser');
        $this->connection->executeStatement(
            'UPDATE users SET realname = :realname WHERE login = :login',
            ['realname' => 'Renamed', 'login' => 'testuser'],
        );
        // Like a new request, where the session's user isn't in the identity map
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        $fresh = $this->provider->refreshUser($user);

        self::assertSame('testuser', $fresh->getUserIdentifier());
        self::assertSame('Renamed', $fresh->getRealname());
    }

    public function testSupportsUser(): void
    {
        self::assertTrue($this->provider->supportsClass(User::class));
        self::assertFalse($this->provider->supportsClass(\stdClass::class));
    }
}
