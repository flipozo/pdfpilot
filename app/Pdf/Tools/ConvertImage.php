<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\Tools\Concerns\RunsImageMagick;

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

        return $this->processImages($this->runner, $inputPaths, $workDir, fn (string $in, string $out): array => [
            $in,
            $out,
        ], $target);
    }
}
