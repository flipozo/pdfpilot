<?php

namespace App\Pdf\Tools;

use App\Pdf\Concerns\ZipsOutputs;
use App\Pdf\Contracts\PdfTool;
use App\Pdf\Tools\Concerns\RunsProcess;

class PdfToJpg implements PdfTool
{
    use RunsProcess;
    use ZipsOutputs;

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
        $command = [$this->binary('pdftoppm'), "-{$flag}", '-r', $dpi, $input, $prefix];
        $this->runProcess($command, $workDir, 180);

        $files = glob($workDir.DIRECTORY_SEPARATOR."page-*.{$ext}") ?: [];
        sort($files, SORT_NATURAL);

        return $this->packageOutputs($files, $workDir, "pages-{$ext}.zip");
    }
}
