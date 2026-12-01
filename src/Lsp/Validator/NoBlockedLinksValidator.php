<?php

declare(strict_types=1);

namespace App\Lsp\Validator;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

final class NoBlockedLinksValidator extends ConstraintValidator
{
    /**
     * @param list<string> $blockedDomains
     */
    public function __construct(
        #[Autowire(param: 'lsp.blocked_domains')]
        private readonly array $blockedDomains,
    ) {}

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof NoBlockedLinks) {
            throw new UnexpectedTypeException($constraint, NoBlockedLinks::class);
        }

        if ($value === null || $value === '') {
            return;
        }

        if (!is_string($value)) {
            throw new UnexpectedValueException($value, 'string');
        }

        foreach ($this->blockedDomains as $domain) {
            if (preg_match('/(?<![\w-])' . preg_quote($domain, '/') . '(?![\w-])/i', $value)) {
                $this->context->buildViolation($constraint->message)
                    ->setParameter('{{ domain }}', $domain)
                    ->addViolation();

                return;
            }
        }
    }
}
