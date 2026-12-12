<?php

namespace App\Pdf\Tools\Concerns;

use App\Pdf\BinaryDetector;
use App\Pdf\Concerns\ZipsOutputs;
use App\Pdf\ProcessRunner;
use App\Pdf\PurePhp\GdImageProcessor;
use GdImage;

trait RunsImageMagick
{
    use ZipsOutputs;

    /**
     * Run ImageMagick (`magick`) if available, otherwise fall back to PHP GD.
     *
     * @param  array<int, string>  $inputPaths
     * @param  callable(string, string): array<int, string>  $buildMagickArgs
     * @param  callable(GdImage, GdImageProcessor, string): void  $gdCallback
     */
    protected function processImagesWithFallback(
        ProcessRunner $runner,
        array $inputPaths,
        string $workDir,
        callable $buildMagickArgs,
        callable $gdCallback,
        ?string $targetExt = null,
    ): string {
        $hasMagick = app(BinaryDetector::class)->hasBinary('magick');
        $outputs = [];
        $gd = new GdImageProcessor;
        $magick = $runner->binary('magick');

        foreach ($inputPaths as $index => $inputPath) {
            $ext = $targetExt ?? strtolower(pathinfo($inputPath, PATHINFO_EXTENSION) ?: 'png');
            $outPath = $workDir.DIRECTORY_SEPARATOR.'image_'.($index + 1).'.'.$ext;

            if ($hasMagick) {
                $args = array_merge([$magick], $buildMagickArgs($inputPath, $outPath));
                $runner->run($args, $workDir, 120);
            } else {
                $image = $gd->load($inputPath);
                $gdCallback($image, $gd, $outPath);
                imagedestroy($image);
            }

            $outputs[] = $outPath;
        }

        return $this->packageOutputs($outputs, $workDir, 'images.zip');
    }
}
