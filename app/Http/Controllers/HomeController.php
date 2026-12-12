<?php

namespace App\Http\Controllers;

use App\Services\ToolAvailability;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(ToolAvailability $availability): Response
    {
        /** @var array<string, array<string, mixed>> $rawTools */
        $rawTools = config('pdftools.tools', []);
        $tools = [];

        foreach ($rawTools as $slug => $tool) {
            $tools[] = [
                'slug' => $slug,
                'name' => $tool['name'],
                'category' => $tool['category'],
                'description' => $tool['description'],
                'icon' => $tool['icon'],
                'enabled' => $availability->isEnabled($slug, $tool),
                'tier' => $tool['tier'] ?? 'free',
            ];
        }

        return Inertia::render('Home', [
            'tools' => $tools,
            'categories' => config('pdftools.categories', []),
        ]);
    }
}
