<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\Tools\Concerns\RunsImageMagick;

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

        return $this->processImages($this->runner, $inputPaths, $workDir, function (string $in, string $out) use ($angle, $flip): array {
            $args = [$in, '-rotate', $angle];
            if ($flip === 'horizontal') {
                $args[] = '-flop';
            } elseif ($flip === 'vertical') {
                $args[] = '-flip';
            }
            $args[] = $out;

            return $args;
        });
    }
}
