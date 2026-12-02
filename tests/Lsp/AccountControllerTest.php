<?php

declare(strict_types=1);

namespace App\Tests\Lsp;

final class AccountControllerTest extends AbstractLspWebTestCase
{
    public function testRegisterFormShows(): void
    {
        $this->client->request('GET', '/lsp/register');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form input[name="registration[login]"]');
    }

    public function testRegisterLegacyRedirect(): void
    {
        $this->client->request('GET', '/lsp', ['action' => 'register']);

        self::assertResponseRedirects('/lsp/register', 301);
    }

    public function testRegisterPasswordMismatch(): void
    {
        $this->submitRegistration(['registration[password][second]' => 'xyz']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', 'Password mismatch');
    }

    public function testRegisterRequiresPassword(): void
    {
        $this->submitRegistration([
            'registration[password][first]'  => '',
            'registration[password][second]' => '',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', 'Please choose a password');
    }

    public function testRegisterDuplicateLogin(): void
    {
        $this->submitRegistration(['registration[login]' => 'lsptest']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', 'already exists');
    }

    public function testRegisterRejectsInvalidUsername(): void
    {
        $this->submitRegistration(['registration[login]' => 'a<b']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', 'invalid characters');
    }

    public function testRegisterRejectsWrongCaptcha(): void
    {
        $this->submitRegistration(['registration[captcha]' => 'zzzzz']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', 'Invalid security code');
        self::assertFalse($this->connection->fetchOne('SELECT id FROM users WHERE login = :login', ['login' => 'brandnewuser']));
    }

    public function testRegisterRequiresCsrfToken(): void
    {
        $this->setSessionCaptcha('abcde');
        $this->client->request('POST', '/lsp/register', ['registration' => [
            'login'    => 'brandnewuser',
            'realname' => 'Brand New',
            'password' => ['first' => 'secretpass', 'second' => 'secretpass'],
            'captcha'  => 'abcde',
        ]]);

        self::assertResponseStatusCodeSame(422);
        self::assertFalse($this->connection->fetchOne('SELECT id FROM users WHERE login = :login', ['login' => 'brandnewuser']));
    }

    public function testRegisterSuccess(): void
    {
        try {
            $this->submitRegistration(['registration[captcha]' => 'ABCDE']);

            self::assertResponseRedirects('/lsp/login');
            $this->client->followRedirect();
            self::assertSelectorTextContains('.alert-success', 'Welcome, brandnewuser!');
            self::assertSame('Brand New', $this->connection->fetchOne(
                'SELECT realname FROM users WHERE login = :login',
                ['login' => 'brandnewuser'],
            ));
        } finally {
            $this->connection->executeStatement(
                'DELETE FROM users WHERE login = :login',
                ['login' => 'brandnewuser'],
            );
        }
    }

    public function testSettingsRequiresLogin(): void
    {
        $this->client->request('GET', '/lsp/settings');

        self::assertResponseRedirects('/lsp/login');
    }

    public function testSettingsFormShownWhenLoggedIn(): void
    {
        $this->client->request('GET', '/lsp/settings', [], [], [
            'PHP_AUTH_USER' => 'lsptest',
            'PHP_AUTH_PW'   => 'lsptestpass',
        ]);

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form input[name="account_settings[realname]"][value="LSP Test"]');
    }

    public function testSettingsPasswordMismatch(): void
    {
        $this->submitSettings([
            'account_settings[password][first]'  => 'abc',
            'account_settings[password][second]' => 'xyz',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', 'Password mismatch');
    }

    public function testSettingsRejectsLongDisplayName(): void
    {
        $this->submitSettings(['account_settings[realname]' => str_repeat('x', 51)]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', 'cannot be more than 50 characters');
    }

    public function testSettingsSavesDisplayNameAndPassword(): void
    {
        $this->submitSettings([
            'account_settings[realname]'         => '  Renamed  ',
            'account_settings[password][first]'  => 'newpassword',
            'account_settings[password][second]' => 'newpassword',
        ]);

        self::assertResponseRedirects('/lsp/settings');
        $this->logIn('lsptest', 'newpassword');
        $this->client->request('GET', '/lsp/settings');
        self::assertSelectorTextContains('.alert-success', 'saved');

        $row = $this->connection->fetchAssociative('SELECT realname, password FROM users WHERE login = :login', ['login' => 'lsptest']);
        self::assertSame('Renamed', $row['realname']);
        self::assertTrue(password_verify('newpassword', $row['password']));
    }

    public function testSettingsKeepsPasswordWhenLeftEmpty(): void
    {
        $this->submitSettings(['account_settings[realname]' => 'Renamed']);
        $password = $this->connection->fetchOne('SELECT password FROM users WHERE login = :login', ['login' => 'lsptest']);

        $this->submitSettings(['account_settings[realname]' => 'Renamed again']);

        self::assertResponseRedirects('/lsp/settings');
        self::assertSame($password, $this->connection->fetchOne('SELECT password FROM users WHERE login = :login', ['login' => 'lsptest']));
    }

    public function testLoginPageReturns200(): void
    {
        $this->client->request('GET', '/lsp/login');

        self::assertResponseIsSuccessful();
    }

    public function testLoginWithValidCredentials(): void
    {
        $this->client->request('GET', '/lsp/login');
        $this->client->submitForm('Log in', [
            '_username' => 'lsptest',
            '_password' => 'lsptestpass',
        ]);

        self::assertResponseRedirects('/lsp');
    }

    public function testLegacyPasswordStaysLoggedInAfterRehash(): void
    {
        // setUp() seeds lsptest with a SHA1 hash. this login rehashes it.
        $this->client->request('GET', '/lsp/login');
        $this->client->submitForm('Log in', [
            '_username' => 'lsptest',
            '_password' => 'lsptestpass',
        ]);

        $this->client->request('GET', '/lsp/settings');

        self::assertResponseIsSuccessful();
        self::assertStringStartsWith('$', (string) $this->connection->fetchOne(
            'SELECT password FROM users WHERE login = :login',
            ['login' => 'lsptest'],
        ));
    }

    public function testLogout(): void
    {
        $this->client->request('GET', '/lsp/login');
        $this->client->submitForm('Log in', [
            '_username' => 'lsptest',
            '_password' => 'lsptestpass',
        ]);
        $this->client->request('GET', '/lsp');

        $this->client->submitForm('Log out');

        self::assertResponseRedirects('/lsp');
        $this->client->request('GET', '/lsp/settings');
        self::assertResponseRedirects('/lsp/login');
    }

    public function testLogoutRequiresCsrfToken(): void
    {
        $this->client->request('GET', '/lsp/login');
        $this->client->submitForm('Log in', [
            '_username' => 'lsptest',
            '_password' => 'lsptestpass',
        ]);

        $this->client->request('POST', '/lsp/logout');

        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/lsp/settings');
        self::assertResponseIsSuccessful();
    }

    public function testLoginWithInvalidCredentials(): void
    {
        $this->client->request('GET', '/lsp/login');
        $this->client->submitForm('Log in', [
            '_username' => 'lsptest',
            '_password' => 'wrongpassword',
        ]);

        self::assertResponseRedirects('/lsp/login');
    }

    public function testLoginThrottledAfterTooManyFailures(): void
    {
        // Use a throwaway username so we don't poison the rate-limiter cache
        // (keyed per-username) for other tests.
        $login = 'throttle_' . bin2hex(random_bytes(4));
        $this->connection->executeStatement(
            'INSERT INTO users (login, password, realname, is_admin) VALUES (:login, :sha1, :realname, 0)',
            ['login' => $login, 'sha1' => sha1('correcthorse'), 'realname' => 'Throttle'],
        );

        try {
            for ($i = 0; $i < 5; $i++) {
                $this->client->request('GET', '/lsp/login');
                $this->client->submitForm('Log in', [
                    '_username' => $login,
                    '_password' => 'wrongpassword',
                ]);
            }

            $this->client->request('GET', '/lsp/login');
            $this->client->submitForm('Log in', [
                '_username' => $login,
                '_password' => 'correcthorse',
            ]);

            $this->client->followRedirect();
            self::assertSelectorTextContains('.alert-danger', 'Too many');
        } finally {
            $this->connection->executeStatement('DELETE FROM users WHERE login = :login', ['login' => $login]);
        }
    }

    public function testHttpBasicAuthWorksInTestEnv(): void
    {
        $this->client->request('GET', '/lsp/login', [], [], [
            'PHP_AUTH_USER' => 'lsptest',
            'PHP_AUTH_PW'   => 'lsptestpass',
        ]);

        self::assertResponseIsSuccessful();
    }

    /**
     * @param array<string, string> $values
     */
    private function submitSettings(array $values): void
    {
        $this->logIn();
        $crawler = $this->client->request('GET', '/lsp/settings');
        $this->client->submit($crawler->selectButton('Save')->form($values));
    }

    /**
     * @param array<string, string> $overrides
     */
    private function submitRegistration(array $overrides = []): void
    {
        $this->setSessionCaptcha('abcde');

        $this->client->request('GET', '/lsp/register');
        $this->client->submitForm('Create account', [
            'registration[login]'             => 'brandnewuser',
            'registration[realname]'          => 'Brand New',
            'registration[password][first]'   => 'secretpass',
            'registration[password][second]'  => 'secretpass',
            'registration[captcha]'           => 'abcde',
            ...$overrides,
        ]);
    }
}
