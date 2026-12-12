<?php

namespace App\Pdf\Tools;

use App\Pdf\BinaryDetector;
use App\Pdf\Contracts\PdfTool;
use App\Pdf\Exceptions\EngineException;
use App\Pdf\ProcessRunner;
use App\Pdf\Tools\Concerns\RendersLaravelPdf;
use App\Pdf\Tools\Concerns\RunsPythonWorker;
use Smalot\PdfParser\Parser;

class ComparePdf implements PdfTool
{
    use RendersLaravelPdf;
    use RunsPythonWorker;

    public function __construct(
        protected ProcessRunner $runner,
        protected BinaryDetector $detector,
    ) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        if (count($inputPaths) < 2) {
            throw new EngineException('Two PDF files are required for comparison.');
        }

        $outPath = $workDir.DIRECTORY_SEPARATOR.'comparison.pdf';

        if (! $this->detector->hasBinary('python')) {
            $parser = new Parser;
            $pages1 = $parser->parseFile($inputPaths[0])->getPages();
            $pages2 = $parser->parseFile($inputPaths[1])->getPages();
            $max = max(count($pages1), count($pages2));
            $blocks = [];

            for ($i = 0; $i < $max; $i++) {
                $t1 = isset($pages1[$i]) ? trim($pages1[$i]->getText()) : '';
                $t2 = isset($pages2[$i]) ? trim($pages2[$i]->getText()) : '';
                $status = $t1 === $t2 ? 'Identical' : 'Differences detected';
                $blocks[] = '<h3>Page '.($i + 1).': '.$status.'</h3>'
                    .'<p><strong>Doc 1 ('.strlen($t1).' chars):</strong> '.e(mb_substr($t1, 0, 600)).'</p>'
                    .'<p><strong>Doc 2 ('.strlen($t2).' chars):</strong> '.e(mb_substr($t2, 0, 600)).'</p>';
            }

            $html = '<!DOCTYPE html><html><body style="font-family:sans-serif;font-size:12px;">'
                .'<h1>PDF Comparison Report</h1>'.implode('<hr>', $blocks).'</body></html>';

            return $this->renderHtmlToPdf($html, $outPath);
        }

        $this->runPython($this->runner, 'compare', [
            '--in1', $inputPaths[0],
            '--in2', $inputPaths[1],
            '--out', $outPath,
            '--mode', (string) ($options['mode'] ?? 'text'),
        ], 180);

        return $outPath;
    }
}
