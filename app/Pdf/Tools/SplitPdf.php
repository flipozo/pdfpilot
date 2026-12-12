<?php

namespace App\Pdf\Tools;

use App\Pdf\BinaryDetector;
use App\Pdf\Concerns\ZipsOutputs;
use App\Pdf\Contracts\PdfTool;
use App\Pdf\Exceptions\EngineException;
use App\Pdf\ProcessRunner;
use App\Pdf\PurePhp\FpdiHelper;

class SplitPdf implements PdfTool
{
    use ZipsOutputs;

    public function __construct(
        protected ProcessRunner $runner,
        protected BinaryDetector $detector,
        protected FpdiHelper $fpdi,
    ) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $input = $inputPaths[0];
        $mode = (string) ($options['mode'] ?? 'every');

        if (! $this->detector->hasBinary('qpdf')) {
            return $this->splitPurePhp($input, $mode, $options, $workDir);
        }

        $qpdf = $this->runner->binary('qpdf');

        if ($mode === 'ranges') {
            $rangesRaw = trim((string) ($options['ranges'] ?? ''));
            if ($rangesRaw === '') {
                throw new EngineException('Please provide page ranges to split.');
            }

            $ranges = array_values(array_filter(array_map('trim', explode(',', $rangesRaw))));
            $outputs = [];

            foreach ($ranges as $index => $range) {
                if (! preg_match('/^\d+(-\d+)?$/', $range)) {
                    throw new EngineException('Invalid page range format.');
                }

                $out = $workDir.DIRECTORY_SEPARATOR.'split_'.($index + 1).'.pdf';
                $this->runner->run([$qpdf, $input, '--pages', $input, $range, '--', $out], $workDir, 120);
                $outputs[] = $out;
            }

            return $this->packageOutputs($outputs, $workDir, 'split.zip');
        }

        $everyN = max(1, (int) ($options['every_n'] ?? 1));
        $pattern = $workDir.DIRECTORY_SEPARATOR.'split_%d.pdf';
        $this->runner->run([$qpdf, "--split-pages={$everyN}", $input, $pattern], $workDir, 120);

        $files = glob($workDir.DIRECTORY_SEPARATOR.'split_*.pdf') ?: [];
        sort($files, SORT_NATURAL);

        return $this->packageOutputs($files, $workDir, 'split.zip');
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function splitPurePhp(string $input, string $mode, array $options, string $workDir): string
    {
        $total = $this->fpdi->pageCount($input);
        $outputs = [];

        if ($mode === 'ranges') {
            $rangesRaw = trim((string) ($options['ranges'] ?? ''));
            if ($rangesRaw === '') {
                throw new EngineException('Please provide page ranges to split.');
            }

            foreach (array_values(array_filter(array_map('trim', explode(',', $rangesRaw)))) as $index => $range) {
                $pages = $this->fpdi->expandPageSpec($range, $total);
                $out = $workDir.DIRECTORY_SEPARATOR.'split_'.($index + 1).'.pdf';
                $this->fpdi->copyPages($input, $pages, $out);
                $outputs[] = $out;
            }

            return $this->packageOutputs($outputs, $workDir, 'split.zip');
        }

        $everyN = max(1, (int) ($options['every_n'] ?? 1));
        foreach (array_chunk(range(1, max(1, $total)), $everyN) as $index => $chunk) {
            $out = $workDir.DIRECTORY_SEPARATOR.'split_'.($index + 1).'.pdf';
            $this->fpdi->copyPages($input, $chunk, $out);
            $outputs[] = $out;
        }

        return $this->packageOutputs($outputs, $workDir, 'split.zip');
    }
}
