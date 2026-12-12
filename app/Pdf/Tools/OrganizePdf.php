<?php

namespace App\Pdf\Tools;

use App\Pdf\BinaryDetector;
use App\Pdf\Contracts\PdfTool;
use App\Pdf\Exceptions\EngineException;
use App\Pdf\PurePhp\FpdiHelper;
use App\Pdf\Tools\Concerns\RunsProcess;

class OrganizePdf implements PdfTool
{
    use RunsProcess;

    public function __construct(
        protected BinaryDetector $detector,
        protected FpdiHelper $fpdi
    ) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $order = preg_replace('/\s+/', '', (string) ($options['page_order'] ?? ''));
        if ($order === '' || ! preg_match('/^[\d,\-]+$/', $order)) {
            throw new EngineException('Please provide a valid page order.');
        }

        $input = $inputPaths[0];
        $outPath = $workDir.DIRECTORY_SEPARATOR.'organized.pdf';

        if (! $this->detector->hasBinary('qpdf')) {
            $total = $this->fpdi->pageCount($input);

            return $this->fpdi->copyPages($input, $this->fpdi->expandPageSpec($order, $total), $outPath);
        }

        $this->runProcess([
            $this->binary('qpdf'),
            $input,
            '--pages',
            $input,
            $order,
            '--',
            $outPath,
        ], $workDir, 120);

        return $outPath;
    }
}
