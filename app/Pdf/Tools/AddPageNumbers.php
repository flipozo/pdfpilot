<?php

namespace App\Pdf\Tools;

use App\Pdf\BinaryDetector;
use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\PurePhp\FpdiHelper;
use App\Pdf\Tools\Concerns\RunsPythonWorker;

class AddPageNumbers implements PdfTool
{
    use RunsPythonWorker;

    public function __construct(
        protected ProcessRunner $runner,
        protected BinaryDetector $detector,
        protected FpdiHelper $fpdi,
    ) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $outPath = $workDir.DIRECTORY_SEPARATOR.'numbered.pdf';
        $position = (string) ($options['position'] ?? 'bottom-center');
        $start = (int) ($options['start_number'] ?? 1);
        $format = (string) ($options['format'] ?? '1');

        if (! $this->detector->hasBinary('python')) {
            return $this->fpdi->addPageNumbers($inputPaths[0], $outPath, $position, $start, $format);
        }

        $this->runPython($this->runner, 'add-page-numbers', [
            '--in', $inputPaths[0],
            '--out', $outPath,
            '--position', $position,
            '--start', (string) $start,
            '--format', $format,
        ]);

        return $outPath;
    }
}
