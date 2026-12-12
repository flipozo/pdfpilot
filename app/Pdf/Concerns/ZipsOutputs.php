<?php

namespace App\Pdf\Concerns;

use App\Pdf\Exceptions\EngineException;
use ZipArchive;

trait ZipsOutputs
{
    /**
     * Return the single output file path or bundle multiple files into a ZIP archive.
     *
     * @param  array<int, string>  $files
     */
    protected function packageOutputs(array $files, string $workDir, string $zipName = 'output.zip'): string
    {
        $files = array_values(array_filter($files, fn (string $path): bool => is_file($path) && filesize($path) > 0));

        if ($files === []) {
            throw new EngineException('No output files were produced.');
        }

        if (count($files) === 1) {
            return $files[0];
        }

        $zipPath = $workDir.DIRECTORY_SEPARATOR.$zipName;
        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new EngineException('Could not create output archive.');
        }

        foreach ($files as $file) {
            $zip->addFile($file, basename($file));
        }

        $zip->close();

        return $zipPath;
    }
}
