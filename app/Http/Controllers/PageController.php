<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function privacy(): Response
    {
        return Inertia::render('Privacy');
    }

    public function terms(): Response
    {
        return Inertia::render('Terms');
    }

    public function pricing(): Response
    {
        return Inertia::render('Pricing', [
            'plans' => config('pdftools.plans', []),
            'prices' => [
                'pro_monthly' => 'pro_monthly',
                'pro_yearly' => 'pro_yearly',
            ],
        ]);
    }
}
