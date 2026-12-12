<?php

namespace App\Pdf\Tools;

use App\Pdf\BinaryDetector;
use App\Pdf\Contracts\PdfTool;
use App\Pdf\Exceptions\EngineException;
use App\Pdf\ProcessRunner;
use App\Pdf\PurePhp\FpdiHelper;
use App\Pdf\Tools\Concerns\RunsPythonWorker;

class SignPdf implements PdfTool
{
    use RunsPythonWorker;

    public function __construct(
        protected ProcessRunner $runner,
        protected BinaryDetector $detector,
        protected FpdiHelper $fpdi,
    ) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        if (count($inputPaths) < 2) {
            throw new EngineException('Please upload both a PDF and a signature image.');
        }

        $pdfPath = $inputPaths[0];
        $sigPath = $inputPaths[1];
        if (str_ends_with(strtolower($sigPath), '.pdf') && ! str_ends_with(strtolower($pdfPath), '.pdf')) {
            [$pdfPath, $sigPath] = [$sigPath, $pdfPath];
        }

        $outPath = $workDir.DIRECTORY_SEPARATOR.'signed.pdf';
        $page = (int) ($options['page'] ?? 1);
        $x = (float) ($options['x'] ?? 72);
        $y = (float) ($options['y'] ?? 72);
        $width = (float) ($options['width'] ?? 150);

        if (! $this->detector->hasBinary('python')) {
            return $this->fpdi->signPdf($pdfPath, $sigPath, $outPath, $page, $x, $y, $width);
        }

        $this->runPython($this->runner, 'sign-pdf', [
            '--in', $pdfPath,
            '--sig', $sigPath,
            '--out', $outPath,
            '--page', (string) $page,
            '--x', (string) $x,
            '--y', (string) $y,
            '--width', (string) $width,
        ]);

        return $outPath;
    }
}
