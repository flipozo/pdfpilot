<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\Tools\Concerns\RunsImageMagick;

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

        return $this->processImages($this->runner, $inputPaths, $workDir, fn (string $in, string $out): array => [
            $in,
            '-resize',
            $geometry,
            $out,
        ]);
    }
}
