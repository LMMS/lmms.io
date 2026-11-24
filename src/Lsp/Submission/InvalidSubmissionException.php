<?php

declare(strict_types=1);

namespace App\Lsp\Submission;

final class InvalidSubmissionException extends \RuntimeException
{
    public function __construct(string $message = 'Please choose a category and license from the list.')
    {
        parent::__construct($message);
    }
}
