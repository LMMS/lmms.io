<?php

declare(strict_types=1);

namespace App\Tests\Lsp;

use App\Lsp\Upload\Filename;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FilenameTest extends TestCase
{
    #[DataProvider('filenameProvider')]
    public function testExtensionAndStem(string $filename, string $extension, string $stem): void
    {
        self::assertSame($extension, Filename::extension($filename));
        self::assertSame($stem, Filename::stem($filename));
    }

    public static function filenameProvider(): array
    {
        return [
            'simple mmp'       => ['song.mmp', 'mmp', 'song'],
            'gzipped mmpz'     => ['song.mmpz', 'mmpz', 'song'],
            'uppercase'        => ['SONG.MMP', 'mmp', 'SONG'],
            'mixed case'       => ['Song.MmPz', 'mmpz', 'Song'],
            'png image'        => ['art.png', 'png', 'art'],
            'tar gz compound'  => ['bundle.tar.gz', 'tar.gz', 'bundle'],
            'tar bz2 compound' => ['Bundle.TAR.bz2', 'tar.bz2', 'Bundle'],
            'no extension'     => ['README', '', 'README'],
            'dot at end'       => ['weird.', '', 'weird.'],
            'multiple dots'    => ['my.song.mmp', 'mmp', 'my.song'],
        ];
    }
}
