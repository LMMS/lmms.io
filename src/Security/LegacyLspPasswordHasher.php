<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\PasswordHasher\PasswordHasherInterface;

final class LegacyLspPasswordHasher implements PasswordHasherInterface
{
    public function hash(#[\SensitiveParameter] string $plainPassword): string
    {
        return sha1(htmlentities($plainPassword));
    }

    public function verify(string $hashedPassword, #[\SensitiveParameter] string $plainPassword): bool
    {
        $hashedPassword = strtolower($hashedPassword);

        foreach ($this->candidates($plainPassword) as $candidate) {
            if (hash_equals($hashedPassword, sha1($candidate))) {
                return true;
            }
        }

        return false;
    }

    public function needsRehash(string $hashedPassword): bool
    {
        return true;
    }

    /**
     * @return list<string>
     */
    private function candidates(string $plainPassword): array
    {
        return array_values(array_unique([
            $plainPassword,
            addslashes($plainPassword),
            htmlentities($plainPassword, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401),
            htmlentities($plainPassword, ENT_COMPAT),
            htmlentities($plainPassword, ENT_COMPAT, 'ISO-8859-1'),
        ]));
    }
}
