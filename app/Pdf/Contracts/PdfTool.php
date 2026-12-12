<?php

namespace App\Pdf\Contracts;

interface PdfTool
{
    /**
     * Execute the PDF or image tool on the given input files.
     *
     * @param  array<int, string>  $inputPaths  Absolute paths to uploaded files
     * @param  array<string, mixed>  $options  Validated options
     * @param  string  $workDir  Job folder for temporary and output files
     * @return string Absolute path to the output file
     */
    public function handle(array $inputPaths, array $options, string $workDir): string;
}
