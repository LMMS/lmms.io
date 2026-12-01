<?php

declare(strict_types=1);

namespace App\Lsp\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class NoBlockedLinks extends Constraint
{
    public string $message = "Sorry, links to {{ domain }} are not allowed.";
}
