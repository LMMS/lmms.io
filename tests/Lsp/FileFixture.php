<?php

declare(strict_types=1);

namespace App\Tests\Lsp;

use App\Lsp\File\File;

final class FileFixture
{
    public static function unsaved(int $id, string $filename = 'song.mmpz'): File
    {
        $file = (new \ReflectionClass(File::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty(File::class, 'id'))->setValue($file, $id);
        (new \ReflectionProperty(File::class, 'filename'))->setValue($file, $filename);

        return $file;
    }
}
