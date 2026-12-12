<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\PurePhp\GdImageProcessor;
use App\Pdf\Tools\Concerns\RunsImageMagick;
use GdImage;

class CompressImage implements PdfTool
{
    use RunsImageMagick;

    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $quality = max(1, min(100, (int) ($options['quality'] ?? 80)));

        return $this->processImagesWithFallback(
            $this->runner,
            $inputPaths,
            $workDir,
            fn (string $in, string $out): array => [$in, '-strip', '-quality', (string) $quality, $out],
            fn (GdImage $image, GdImageProcessor $gd, string $out) => $gd->save($image, $out, $quality),
        );
    }
}
