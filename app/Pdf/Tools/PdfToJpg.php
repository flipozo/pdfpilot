<?php

namespace App\Pdf\Tools;

use App\Pdf\Concerns\ZipsOutputs;
use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;

class PdfToJpg implements PdfTool
{
    use ZipsOutputs;

    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        return $this->renderPages($inputPaths[0], $options, $workDir, 'jpeg', 'jpg');
    }

    /**
     * @param  array<string, mixed>  $options
     */
    protected function renderPages(string $input, array $options, string $workDir, string $flag, string $ext): string
    {
        $dpi = in_array((string) ($options['dpi'] ?? '150'), ['72', '150', '300'], true)
            ? (string) $options['dpi']
            : '150';

        $prefix = $workDir.DIRECTORY_SEPARATOR.'page';
        $command = [$this->runner->binary('pdftoppm'), "-{$flag}", '-r', $dpi, $input, $prefix];
        $this->runner->run($command, $workDir, 180);

        $files = glob($workDir.DIRECTORY_SEPARATOR."page-*.{$ext}") ?: [];
        sort($files, SORT_NATURAL);

        return $this->packageOutputs($files, $workDir, "pages-{$ext}.zip");
    }
}
