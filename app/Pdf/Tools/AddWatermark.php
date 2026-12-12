<?php

namespace App\Pdf\Tools;

use App\Pdf\BinaryDetector;
use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\PurePhp\FpdiHelper;
use App\Pdf\Tools\Concerns\RunsPythonWorker;

class AddWatermark implements PdfTool
{
    use RunsPythonWorker;

    public function __construct(
        protected ProcessRunner $runner,
        protected BinaryDetector $detector,
        protected FpdiHelper $fpdi,
    ) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $outPath = $workDir.DIRECTORY_SEPARATOR.'watermarked.pdf';
        $text = (string) ($options['text'] ?? 'CONFIDENTIAL');

        if (! $this->detector->hasBinary('python')) {
            return $this->fpdi->addWatermark($inputPaths[0], $outPath, $text);
        }

        $this->runPython($this->runner, 'watermark', [
            '--in', $inputPaths[0],
            '--out', $outPath,
            '--text', $text,
            '--opacity', (string) ($options['opacity'] ?? 0.25),
            '--position', (string) ($options['position'] ?? 'center'),
            '--rotation', (string) ($options['rotation'] ?? 45),
        ]);

        return $outPath;
    }
}
