<?php

declare(strict_types=1);

namespace App\Lsp\Preview\Image;

use App\Lsp\Upload\Filename;
use Intervention\Image\Exceptions\RuntimeException;
use Intervention\Image\ImageManager;

final class WebpImageConverter
{
    private const EXTENSIONS = ['jpg', 'jpeg', 'gif', 'bmp', 'png', 'webp'];
    private const MAX_WIDTH = 1200;
    private const MAX_PIXELS = 16_000_000;
    private const QUALITY = 75;

    private readonly ImageManager $images;

    public function __construct()
    {
        $this->images = ImageManager::gd(decodeAnimation: false);
    }

    public function supports(string $filename): bool
    {
        return in_array(Filename::extension($filename), self::EXTENSIONS, true);
    }

    public function convert(string $data): ?ConvertedImage
    {
        [$width, $height] = @getimagesizefromstring($data) ?: [0, 0];
        if ($width * $height === 0 || $width * $height > self::MAX_PIXELS) {
            return null;
        }

        try {
            $image = $this->images->read($data)->scaleDown(width: self::MAX_WIDTH);

            return new ConvertedImage($image->toWebp(quality: self::QUALITY)->toString(), $image->width(), $image->height());
        } catch (RuntimeException) {
            return null;
        }
    }
}
