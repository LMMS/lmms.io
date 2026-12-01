<?php

declare(strict_types=1);

namespace App\Lsp\Account;

use App\Security\User;
use App\Security\UserRepository;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;

final class AccountService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordHasherFactoryInterface $hasherFactory,
    ) {}

    public function register(Registration $registration): void
    {
        $this->users->save(new User($registration->login, $this->hash($registration->password), $registration->realname));
    }

    public function updateSettings(User $user, SettingsUpdate $update): ?string
    {
        $error = match (true) {
            $update->password !== $update->passwordConfirmation
                => 'Password mismatch.',
            strlen($update->realname) > 50
                => 'Full name cannot be more than 50 characters long.',
            default => null,
        };

        if ($error !== null) {
            return $error;
        }

        $user->setRealname($update->realname);

        if ($update->password !== '') {
            $user->setPassword($this->hash($update->password));
        }

        $this->users->save($user);

        return null;
    }

    private function hash(string $plainPassword): string
    {
        return $this->hasherFactory->getPasswordHasher(User::class)->hash($plainPassword);
    }
}
