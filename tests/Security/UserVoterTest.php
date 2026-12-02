<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Security\User;
use App\Security\UserVoter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class UserVoterTest extends TestCase
{
    #[DataProvider('deleteProvider')]
    public function testDelete(?bool $actorIsAdmin, bool $targetIsAdmin, int $expected): void
    {
        $token = $actorIsAdmin === null
            ? new NullToken()
            : new UsernamePasswordToken(new User('actor', '', null, $actorIsAdmin), 'main');

        self::assertSame($expected, (new UserVoter())->vote($token, new User('target', '', null, $targetIsAdmin), [UserVoter::DELETE]));
    }

    public static function deleteProvider(): array
    {
        return [
            'admin deletes user'  => [true, false, VoterInterface::ACCESS_GRANTED],
            'admin deletes admin' => [true, true, VoterInterface::ACCESS_DENIED],
            'user deletes user'   => [false, false, VoterInterface::ACCESS_DENIED],
            'anonymous'           => [null, false, VoterInterface::ACCESS_DENIED],
        ];
    }
}
