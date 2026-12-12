<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\Exceptions\EngineException;
use App\Pdf\ProcessRunner;

class RemovePages implements PdfTool
{
    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $pages = trim((string) ($options['pages'] ?? ''));
        if ($pages === '' || ! preg_match('/^[\d,\-\s]+$/', $pages)) {
            throw new EngineException('Please specify valid page numbers to remove.');
        }

        $input = $inputPaths[0];
        $totalPages = (int) trim($this->runner->run([$this->runner->binary('qpdf'), '--show-npages', $input], $workDir, 30));
        $toRemove = $this->expandPages($pages, $totalPages);
        $keep = array_values(array_diff(range(1, max(1, $totalPages)), $toRemove));

        if ($keep === []) {
            throw new EngineException('Cannot remove all pages from the PDF.');
        }

        $outPath = $workDir.DIRECTORY_SEPARATOR.'removed.pdf';
        $this->runner->run([
            $this->runner->binary('qpdf'),
            $input,
            '--pages',
            $input,
            implode(',', $keep),
            '--',
            $outPath,
        ], $workDir, 120);

        return $outPath;
    }

    /**
     * @return array<int, int>
     */
    private function expandPages(string $spec, int $max): array
    {
        $result = [];
        foreach (explode(',', $spec) as $part) {
            $part = trim($part);
            if (str_contains($part, '-')) {
                [$start, $end] = array_map('intval', explode('-', $part, 2));
                for ($i = max(1, $start); $i <= min($max, $end); $i++) {
                    $result[] = $i;
                }
            } elseif (ctype_digit($part)) {
                $num = (int) $part;
                if ($num >= 1 && $num <= $max) {
                    $result[] = $num;
                }
            }
        }

        return array_values(array_unique($result));
    }
}
