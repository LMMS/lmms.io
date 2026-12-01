<?php

declare(strict_types=1);

namespace App\Lsp\Comment;

use App\Lsp\Validator\NoBlockedLinks;
use Symfony\Component\Validator\Constraints as Assert;

final class CommentInput
{
    #[Assert\NotBlank(message: 'Please type a message.')]
    #[NoBlockedLinks]
    public string $text = '';
}
