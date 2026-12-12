<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\Tools\Concerns\RunsImageMagick;

class WatermarkImage implements PdfTool
{
    use RunsImageMagick;

    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $text = (string) ($options['text'] ?? 'PDFTools');
        $opacity = max(1, min(100, (int) ($options['opacity'] ?? 40)));
        $alpha = round($opacity / 100, 2);
        $gravity = match ((string) ($options['position'] ?? 'bottom-right')) {
            'center' => 'Center',
            'bottom-left' => 'SouthWest',
            'top-right' => 'NorthEast',
            'top-left' => 'NorthWest',
            default => 'SouthEast',
        };

        return $this->processImages($this->runner, $inputPaths, $workDir, fn (string $in, string $out): array => [
            $in,
            '-gravity',
            $gravity,
            '-fill',
            "rgba(255,255,255,{$alpha})",
            '-pointsize',
            '28',
            '-annotate',
            '+20+20',
            $text,
            $out,
        ]);
    }
}
