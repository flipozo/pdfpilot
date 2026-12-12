<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\PurePhp\GdImageProcessor;
use App\Pdf\Tools\Concerns\RunsImageMagick;
use GdImage;

class WatermarkImage implements PdfTool
{
    use RunsImageMagick;

    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $text = (string) ($options['text'] ?? 'PDFTools');
        $opacity = max(1, min(100, (int) ($options['opacity'] ?? 40)));
        $alpha = round($opacity / 100, 2);
        $position = (string) ($options['position'] ?? 'bottom-right');
        $gravity = match ($position) {
            'center' => 'Center',
            'bottom-left' => 'SouthWest',
            'top-right' => 'NorthEast',
            'top-left' => 'NorthWest',
            default => 'SouthEast',
        };

        return $this->processImagesWithFallback(
            $this->runner,
            $inputPaths,
            $workDir,
            fn (string $in, string $out): array => [
                $in, '-gravity', $gravity, '-fill', "rgba(255,255,255,{$alpha})",
                '-pointsize', '28', '-annotate', '+20+20', $text, $out,
            ],
            function (GdImage $image, GdImageProcessor $gd, string $out) use ($text, $opacity, $position): void {
                $gdAlpha = (int) round(127 - ($opacity / 100 * 127));
                $color = imagecolorallocatealpha($image, 255, 255, 255, max(0, min(127, $gdAlpha)));
                $w = imagesx($image);
                $h = imagesy($image);
                $textW = strlen($text) * 9;
                [$x, $y] = match ($position) {
                    'center' => [(int) (($w - $textW) / 2), (int) ($h / 2)],
                    'bottom-left' => [20, max(20, $h - 30)],
                    'top-right' => [max(20, $w - $textW - 20), 20],
                    'top-left' => [20, 20],
                    default => [max(20, $w - $textW - 20), max(20, $h - 30)],
                };
                if ($color !== false) {
                    imagestring($image, 5, $x, $y, $text, $color);
                }
                $gd->save($image, $out);
            },
        );
    }
}
