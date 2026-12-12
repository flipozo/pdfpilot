<?php

namespace App\Pdf\Tools;

class PdfToPng extends PdfToJpg
{
    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        return $this->renderPages($inputPaths[0], $options, $workDir, 'png', 'png');
    }
}
