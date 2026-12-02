<?php

declare(strict_types=1);

namespace App\Lsp\Account;

use App\Security\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class CreateUser
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
    ) {}

    public function __invoke(Registration $registration): User
    {
        $user = new User($registration->login, '', $registration->realname);
        $user->setPassword($this->passwordHasher->hashPassword($user, $registration->password));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }
}
