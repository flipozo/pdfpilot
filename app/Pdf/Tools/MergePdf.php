<?php

namespace App\Pdf\Tools;

use App\Pdf\BinaryDetector;
use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\PurePhp\FpdiHelper;

class MergePdf implements PdfTool
{
    public function __construct(
        protected ProcessRunner $runner,
        protected BinaryDetector $detector,
        protected FpdiHelper $fpdi,
    ) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $outPath = $workDir.DIRECTORY_SEPARATOR.'merged.pdf';

        if (! $this->detector->hasBinary('qpdf')) {
            return $this->fpdi->merge($inputPaths, $outPath);
        }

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
