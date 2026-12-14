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
            $tools[] = $availability->applyOverrides($slug, $tool);
        }

        return Inertia::render('Home', [
            'tools' => $tools,
            'categories' => config('pdftools.categories', []),
        ]);
    }
}
