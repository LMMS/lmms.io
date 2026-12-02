<?php

declare(strict_types=1);

namespace App\Lsp\Upload;

final class Filename
{
    /**
     * "beat.tar.gz" → "tar.gz", "Beat.MMPZ" → "mmpz", "README" → ""
     */
    public static function extension(string $filename): string
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if ($extension !== '' && str_ends_with(strtolower(pathinfo($filename, PATHINFO_FILENAME)), '.tar')) {
            return 'tar.' . $extension;
        }

        return $extension;
    }

    /**
     * "beat.tar.gz" → "beat"
     */
    public static function stem(string $filename): string
    {
        $extension = self::extension($filename);

        return $extension === '' ? $filename : substr($filename, 0, -strlen($extension) - 1);
    }
}
