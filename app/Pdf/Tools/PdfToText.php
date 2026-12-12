<?php

namespace App\Pdf\Tools;

use App\Pdf\BinaryDetector;
use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use Smalot\PdfParser\Parser;

class PdfToText implements PdfTool
{
    public function __construct(
        protected ProcessRunner $runner,
        protected BinaryDetector $detector,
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

        $command = [$this->runner->binary('pdftotext')];
        if ((bool) ($options['keep_layout'] ?? true)) {
            $command[] = '-layout';
        }
        $command[] = $inputPaths[0];
        $command[] = $outPath;

        $this->runner->run($command, $workDir, 120);

        return $outPath;
    }
}
