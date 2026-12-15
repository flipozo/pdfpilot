<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ScanToPdfController extends Controller
{
    public function show(Request $request): Response
    {
        $tool = $request->attributes->get('tool_config');

        return Inertia::render('ScanToPdf', [
            'tool' => [
                'local' => true,
                'slug' => $tool['slug'],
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
