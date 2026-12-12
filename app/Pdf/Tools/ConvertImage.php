<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\PurePhp\GdImageProcessor;
use App\Pdf\Tools\Concerns\RunsImageMagick;
use GdImage;

class ConvertImage implements PdfTool
{
    use RunsImageMagick;

    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $target = strtolower((string) ($options['target'] ?? 'webp'));
        if (! in_array($target, ['jpg', 'png', 'webp'], true)) {
            $target = 'webp';
        }

        return $this->processImagesWithFallback(
            $this->runner,
            $inputPaths,
            $workDir,
            fn (string $in, string $out): array => [$in, $out],
            fn (GdImage $image, GdImageProcessor $gd, string $out) => $gd->save($image, $out),
            $target,
        );
    }
}
