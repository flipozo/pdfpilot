<?php

namespace App\Pdf\Tools;

use App\Pdf\BinaryDetector;
use App\Pdf\Contracts\PdfTool;
use App\Pdf\PurePhp\FpdiHelper;
use App\Pdf\Tools\Concerns\RunsProcess;

class MergePdf implements PdfTool
{
    use RunsProcess;

    public function __construct(
        protected BinaryDetector $detector,
        protected FpdiHelper $fpdi
    ) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $outPath = $workDir.DIRECTORY_SEPARATOR.'merged.pdf';

        if (! $this->detector->hasBinary('qpdf')) {
            return $this->fpdi->merge($inputPaths, $outPath);
        }

        $command = [$this->binary('qpdf'), '--empty', '--pages'];
        foreach ($inputPaths as $path) {
            $command[] = $path;
        }
        $command[] = '--';
        $command[] = $outPath;

        $this->runProcess($command, $workDir, 120);

        return $outPath;
    }
}
