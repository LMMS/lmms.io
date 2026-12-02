<?php

declare(strict_types=1);

namespace App\Lsp\Account;

use App\Security\User;
use Symfony\Component\Validator\Constraints as Assert;

final class AccountSettings
{
    #[Assert\Length(max: 50, maxMessage: 'Full name cannot be more than {{ limit }} characters long.')]
    public string $realname = '';

    public ?string $password = null;

    public static function of(User $user): self
    {
        $settings = new self();
        $settings->realname = $user->getRealname() ?? '';

        return $settings;
    }
}
