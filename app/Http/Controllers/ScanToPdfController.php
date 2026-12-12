<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class ScanToPdfController extends Controller
{
    public function show(): Response
    {
        $tool = config('pdftools.tools.scan-to-pdf');

        return Inertia::render('ScanToPdf', [
            'tool' => [
                'slug' => 'scan-to-pdf',
                'name' => $tool['name'],
                'description' => $tool['description'],
                'tier' => $tool['tier'] ?? 'free',
                'accepted_mimes' => $tool['accepted_mimes'] ?? ['image/jpeg', 'image/png', 'image/webp'],
                'min_files' => (int) ($tool['min_files'] ?? 1),
                'max_files' => (int) ($tool['max_files'] ?? 30),
                'options' => $tool['options'] ?? [],
            ],
        ]);
    }
}
