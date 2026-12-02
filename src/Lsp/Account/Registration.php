<?php

declare(strict_types=1);

namespace App\Lsp\Account;

use App\Security\User;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(fields: 'login', entityClass: User::class, message: 'The user {{ value }} already exists.')]
final class Registration
{
    #[Assert\NotBlank(message: 'Please choose a username.')]
    #[Assert\Length(max: 16, maxMessage: 'Username cannot be more than {{ limit }} characters long.')]
    #[Assert\Regex('/^[^&<>"\']*$/u', message: 'Username contains invalid characters.')]
    public string $login = '';

    #[Assert\Length(max: 50, maxMessage: 'Full name cannot be more than {{ limit }} characters long.')]
    public string $realname = '';

    #[Assert\NotBlank(message: 'Please choose a password.')]
    public ?string $password = null;
}
