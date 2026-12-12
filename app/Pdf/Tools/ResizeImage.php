<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\PurePhp\GdImageProcessor;
use App\Pdf\Tools\Concerns\RunsImageMagick;
use GdImage;

class ResizeImage implements PdfTool
{
    use RunsImageMagick;

    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $width = max(1, (int) ($options['width'] ?? 1200));
        $height = max(0, (int) ($options['height'] ?? 0));
        $keepAspect = (bool) ($options['keep_aspect_ratio'] ?? true);

        $geometry = $height > 0
            ? ($keepAspect ? "{$width}x{$height}" : "{$width}x{$height}!")
            : "{$width}x";

        return $this->processImagesWithFallback(
            $this->runner,
            $inputPaths,
            $workDir,
            fn (string $in, string $out): array => [$in, '-resize', $geometry, $out],
            function (GdImage $image, GdImageProcessor $gd, string $out) use ($width, $height, $keepAspect): void {
                $srcW = imagesx($image);
                $srcH = imagesy($image);
                $targetH = $height > 0 ? $height : (int) round($srcH * ($width / max(1, $srcW)));
                if ($keepAspect && $height > 0) {
                    $ratio = min($width / max(1, $srcW), $height / max(1, $srcH));
                    $targetW = max(1, (int) round($srcW * $ratio));
                    $targetH = max(1, (int) round($srcH * $ratio));
                } else {
                    $targetW = $width;
                }
                $resized = imagescale($image, $targetW, $targetH);
                if ($resized instanceof GdImage) {
                    $gd->save($resized, $out);
                    imagedestroy($resized);
                }
            },
        );
    }
}
