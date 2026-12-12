<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\Tools\Concerns\RunsImageMagick;

class CompressImage implements PdfTool
{
    use RunsImageMagick;

    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $quality = max(1, min(100, (int) ($options['quality'] ?? 80)));

        return $this->processImages($this->runner, $inputPaths, $workDir, fn (string $in, string $out): array => [
            $in,
            '-strip',
            '-quality',
            (string) $quality,
            $out,
        ]);
    }
}
