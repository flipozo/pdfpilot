<?php

namespace App\Pdf\PurePhp;

use App\Pdf\Exceptions\EngineException;
use GdImage;

class GdImageProcessor
{
    public function load(string $path): GdImage
    {
        $info = @getimagesize($path);
        if ($info === false) {
            throw new EngineException('Invalid or unsupported image file.');
        }

        $image = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };

        if (! $image instanceof GdImage) {
            throw new EngineException('Could not decode image.');
        }

        return $image;
    }

    public function save(GdImage $image, string $outPath, int $quality = 85): void
    {
        $ext = strtolower(pathinfo($outPath, PATHINFO_EXTENSION));
        $quality = max(1, min(100, $quality));

        $ok = match ($ext) {
            'jpg', 'jpeg' => imagejpeg($image, $outPath, $quality),
            'png' => imagepng($image, $outPath, (int) round((100 - $quality) * 9 / 100)),
            'webp' => function_exists('imagewebp') ? imagewebp($image, $outPath, $quality) : false,
            default => imagepng($image, $outPath),
        };

        if (! $ok) {
            throw new EngineException('Could not save processed image.');
        }
    }
}
