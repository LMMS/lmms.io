<?php

declare(strict_types=1);

namespace App\Lsp\File;

use App\Security\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, File>
 */
final class FileVoter extends Voter
{
    public const EDIT = 'LSP_POST_EDIT';
    public const RATE = 'LSP_POST_RATE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::EDIT, self::RATE], true) && $subject instanceof File;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        return match ($attribute) {
            self::EDIT => $subject->canBeEditedBy($user),
            self::RATE => $subject->canBeRatedBy($user),
        };
    }
}
