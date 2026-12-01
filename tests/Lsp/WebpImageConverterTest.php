<?php

declare(strict_types=1);

namespace App\Tests\Lsp;

use App\Lsp\Preview\Image\WebpImageConverter;
use PHPUnit\Framework\TestCase;

final class WebpImageConverterTest extends TestCase
{
    private WebpImageConverter $converter;

    protected function setUp(): void
    {
        $this->converter = new WebpImageConverter();
    }

    private function png(int $width, int $height): string
    {
        $im = imagecreatetruecolor($width, $height);
        imagefill($im, 0, 0, imagecolorallocate($im, 200, 100, 50));
        ob_start();
        imagepng($im);

        return (string) ob_get_clean();
    }

    public function testScalesLargeImagesDownToMaxWidth(): void
    {
        $image = $this->converter->convert($this->png(2400, 1600));

        self::assertSame([1200, 800], [$image->width, $image->height]);
        self::assertSame([1200, 800, IMAGETYPE_WEBP], array_slice(getimagesizefromstring($image->contents), 0, 3));
    }

    public function testKeepsSmallImagesAtTheirSize(): void
    {
        $image = $this->converter->convert($this->png(128, 64));

        self::assertSame([128, 64], [$image->width, $image->height]);
    }

    public function testSupportsOnlyImageExtensions(): void
    {
        self::assertTrue($this->converter->supports('Art.PNG'));
        self::assertFalse($this->converter->supports('song.wav'));
    }

    public function testUndecodableImageIsRejected(): void
    {
        self::assertNull($this->converter->convert('not a png'));
    }

    public function testOversizedImageIsNotDecoded(): void
    {
        [$width, $height] = [5000, 4000];
        $deflate = deflate_init(ZLIB_ENCODING_DEFLATE);
        $row = str_repeat("\0", $width + 1);
        $idat = '';
        for ($y = 0; $y < $height; $y++) {
            $idat .= deflate_add($deflate, $row, ZLIB_NO_FLUSH);
        }
        $idat .= deflate_add($deflate, '', ZLIB_FINISH);

        $chunk = fn (string $type, string $data) => pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));

        self::assertNull($this->converter->convert("\x89PNG\r\n\x1a\n"
            . $chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 0, 0, 0, 0))
            . $chunk('IDAT', $idat)
            . $chunk('IEND', '')));
    }
}
