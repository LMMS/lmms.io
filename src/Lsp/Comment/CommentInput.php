<?php

declare(strict_types=1);

namespace App\Lsp\Comment;

use Symfony\Component\Validator\Constraints as Assert;

final class CommentInput
{
    #[Assert\NotBlank(message: 'Please type a message.')]
    public string $text = '';
}
