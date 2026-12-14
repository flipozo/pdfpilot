<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Services\ToolAvailability;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(ToolAvailability $availability): Response
    {
        return Inertia::render('Home', [
            'tools' => $availability->catalog(),
            'faqs' => Schema::hasTable('faqs') ? Faq::query()->where('is_published', true)
                ->orderBy('sort_order')->orderBy('id')->limit(3)
                ->get(['id', 'question', 'answer']) : [],
            'categories' => config('pdftools.categories', []),
        ]);
    }
}
