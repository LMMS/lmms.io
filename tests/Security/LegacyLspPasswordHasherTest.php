<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Security\LegacyLspPasswordHasher;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PasswordHasher\Exception\InvalidPasswordException;

final class LegacyLspPasswordHasherTest extends TestCase
{
    private const PASSWORD = '!"#¤%&/()=?@£${[]}\.,_:;\'<>é';

    /**
     * @return iterable<string, array{string}>
     */
    public static function legacyHashes(): iterable
    {
        yield 'raw' => [sha1(self::PASSWORD)];
        yield 'magic quotes' => [sha1(addslashes(self::PASSWORD))];
        yield 'PHP 8.1+ htmlentities' => [sha1(htmlentities(self::PASSWORD, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401))];
        yield 'PHP 5.4-8.0 htmlentities' => [sha1(htmlentities(self::PASSWORD, ENT_COMPAT))];
        yield 'PHP 5.3 htmlentities' => [sha1(htmlentities(self::PASSWORD, ENT_COMPAT, 'ISO-8859-1'))];
        yield 'uppercase hex' => [strtoupper(sha1(htmlentities(self::PASSWORD)))];
    }

    #[DataProvider('legacyHashes')]
    public function testVerifiesLegacyHash(string $hash): void
    {
        self::assertTrue((new LegacyLspPasswordHasher())->verify($hash, self::PASSWORD));
    }

    public function testRejectsWrongPassword(): void
    {
        $hasher = new LegacyLspPasswordHasher();

        self::assertFalse($hasher->verify(sha1(htmlentities(self::PASSWORD)), 'wrong'));
        self::assertFalse($hasher->verify(sha1('&quot;'), '"x'));
    }

    public function testRejectsEmptyPassword(): void
    {
        self::assertFalse((new LegacyLspPasswordHasher())->verify(sha1(''), ''));
    }

    public function testRejectsPasswordLongerThan4096Bytes(): void
    {
        $password = str_repeat('a', 4097);

        self::assertFalse((new LegacyLspPasswordHasher())->verify(sha1($password), $password));
    }

    public function testRefusesToHashPasswordLongerThan4096Bytes(): void
    {
        $this->expectException(InvalidPasswordException::class);

        (new LegacyLspPasswordHasher())->hash(str_repeat('a', 4097));
    }
}
