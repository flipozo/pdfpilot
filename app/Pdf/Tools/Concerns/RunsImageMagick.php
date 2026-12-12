<?php

namespace App\Pdf\Tools\Concerns;

use App\Pdf\Concerns\ZipsOutputs;
use App\Pdf\ProcessRunner;

trait RunsImageMagick
{
    use ZipsOutputs;

    /**
     * Run ImageMagick (`magick`) on each input file and package the outputs.
     *
     * @param  array<int, string>  $inputPaths
     * @param  callable(string, string): array<int, string>  $buildArgs
     */
    protected function processImages(
        ProcessRunner $runner,
        array $inputPaths,
        string $workDir,
        callable $buildArgs,
        ?string $targetExt = null,
    ): string {
        $outputs = [];
        $magick = $runner->binary('magick');

        foreach ($inputPaths as $index => $inputPath) {
            $ext = $targetExt ?? strtolower(pathinfo($inputPath, PATHINFO_EXTENSION) ?: 'png');
            $outPath = $workDir.DIRECTORY_SEPARATOR.'image_'.($index + 1).'.'.$ext;
            $args = array_merge([$magick], $buildArgs($inputPath, $outPath));
            $runner->run($args, $workDir, 120);
            $outputs[] = $outPath;
        }

        return $this->packageOutputs($outputs, $workDir, 'images.zip');
    }
}
