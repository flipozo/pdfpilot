<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\PurePhp\GdImageProcessor;
use App\Pdf\Tools\Concerns\RunsImageMagick;
use GdImage;

class RotateImage implements PdfTool
{
    use RunsImageMagick;

    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $angle = in_array((string) ($options['angle'] ?? '90'), ['90', '180', '270'], true)
            ? (string) $options['angle']
            : '90';
        $flip = (string) ($options['flip'] ?? 'none');

        return $this->processImagesWithFallback(
            $this->runner,
            $inputPaths,
            $workDir,
            function (string $in, string $out) use ($angle, $flip): array {
                $args = [$in, '-rotate', $angle];
                if ($flip === 'horizontal') {
                    $args[] = '-flop';
                } elseif ($flip === 'vertical') {
                    $args[] = '-flip';
                }
                $args[] = $out;

                return $args;
            },
            function (GdImage $image, GdImageProcessor $gd, string $out) use ($angle, $flip): void {
                $rotated = imagerotate($image, -(int) $angle, 0);
                if (! $rotated instanceof GdImage) {
                    $rotated = $image;
                }
                if ($flip === 'horizontal') {
                    imageflip($rotated, IMG_FLIP_HORIZONTAL);
                } elseif ($flip === 'vertical') {
                    imageflip($rotated, IMG_FLIP_VERTICAL);
                }
                $gd->save($rotated, $out);
                if ($rotated !== $image) {
                    imagedestroy($rotated);
                }
            },
        );
    }
}
