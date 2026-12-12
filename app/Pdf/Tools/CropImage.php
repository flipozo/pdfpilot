<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\PurePhp\GdImageProcessor;
use App\Pdf\Tools\Concerns\RunsImageMagick;
use GdImage;

class CropImage implements PdfTool
{
    use RunsImageMagick;

    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $x = max(0, (int) ($options['x'] ?? 0));
        $y = max(0, (int) ($options['y'] ?? 0));
        $width = max(1, (int) ($options['width'] ?? 500));
        $height = max(1, (int) ($options['height'] ?? 500));

        return $this->processImagesWithFallback(
            $this->runner,
            $inputPaths,
            $workDir,
            fn (string $in, string $out): array => [$in, '-crop', "{$width}x{$height}+{$x}+{$y}", '+repage', $out],
            function (GdImage $image, GdImageProcessor $gd, string $out) use ($x, $y, $width, $height): void {
                $cropped = imagecrop($image, ['x' => $x, 'y' => $y, 'width' => $width, 'height' => $height]);
                if ($cropped instanceof GdImage) {
                    $gd->save($cropped, $out);
                    imagedestroy($cropped);
                }
            },
        );
    }
}
