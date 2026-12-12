<?php

namespace App\Pdf\Tools;

use App\Pdf\BinaryDetector;
use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\PurePhp\FpdiHelper;
use App\Pdf\Tools\Concerns\RunsPythonWorker;

class EditPdf implements PdfTool
{
    use RunsPythonWorker;

    public function __construct(
        protected ProcessRunner $runner,
        protected BinaryDetector $detector,
        protected FpdiHelper $fpdi,
    ) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $outPath = $workDir.DIRECTORY_SEPARATOR.'edited.pdf';
        $page = (int) ($options['page'] ?? 1);
        $x = (float) ($options['x'] ?? 72);
        $y = (float) ($options['y'] ?? 72);
        $text = (string) ($options['text'] ?? '');
        $size = (float) ($options['size'] ?? 14);
        $color = (string) ($options['color'] ?? '#111827');

        if (! $this->detector->hasBinary('python')) {
            return $this->fpdi->editText($inputPaths[0], $outPath, $page, $x, $y, $text, $size, $color);
        }

        $this->runPython($this->runner, 'edit-pdf', [
            '--in', $inputPaths[0],
            '--out', $outPath,
            '--page', (string) $page,
            '--x', (string) $x,
            '--y', (string) $y,
            '--text', $text,
            '--size', (string) $size,
            '--color', $color,
        ]);

        return $outPath;
    }
}
