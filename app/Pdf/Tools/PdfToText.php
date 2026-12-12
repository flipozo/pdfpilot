<?php

namespace App\Pdf\Tools;

use App\Pdf\BinaryDetector;
use App\Pdf\Contracts\PdfTool;
use App\Pdf\Tools\Concerns\RunsProcess;
use Smalot\PdfParser\Parser;

class PdfToText implements PdfTool
{
    use RunsProcess;

    public function __construct(
        protected BinaryDetector $detector
    ) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $outPath = $workDir.DIRECTORY_SEPARATOR.'extracted.txt';

        if (! $this->detector->hasBinary('pdftotext')) {
            $parser = new Parser;
            $pdf = $parser->parseFile($inputPaths[0]);
            file_put_contents($outPath, $pdf->getText());

            return $outPath;
        }

        $command = [$this->binary('pdftotext')];
        if ((bool) ($options['keep_layout'] ?? true)) {
            $command[] = '-layout';
        }
        $command[] = $inputPaths[0];
        $command[] = $outPath;

        $this->runProcess($command, $workDir, 120);

        return $outPath;
    }
}
