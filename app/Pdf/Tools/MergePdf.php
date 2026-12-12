<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;

class MergePdf implements PdfTool
{
    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $outPath = $workDir.DIRECTORY_SEPARATOR.'merged.pdf';
        $command = [$this->runner->binary('qpdf'), '--empty', '--pages'];

        foreach ($inputPaths as $path) {
            $command[] = $path;
        }

        $command[] = '--';
        $command[] = $outPath;

        $this->runner->run($command, $workDir, 120);

        return $outPath;
    }
}
