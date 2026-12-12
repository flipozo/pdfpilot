<?php

namespace App\Pdf\Tools;

use App\Pdf\BinaryDetector;
use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\Tools\Concerns\RunsPythonWorker;
use Smalot\PdfParser\Parser;

class PdfToMarkdown implements PdfTool
{
    use RunsPythonWorker;

    public function __construct(
        protected ProcessRunner $runner,
        protected BinaryDetector $detector,
    ) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $outPath = $workDir.DIRECTORY_SEPARATOR.'document.md';

        if (! $this->detector->hasBinary('python')) {
            $parser = new Parser;
            $pdf = $parser->parseFile($inputPaths[0]);
            $sections = [];
            foreach ($pdf->getPages() as $index => $page) {
                $sections[] = '## Page '.($index + 1)."\n\n".trim($page->getText());
            }
            file_put_contents($outPath, implode("\n\n---\n\n", $sections));

            return $outPath;
        }

        $this->runPython($this->runner, 'pdf-to-markdown', ['--in', $inputPaths[0], '--out', $outPath], 180);

        return $outPath;
    }
}
