<?php

namespace App\Http\Controllers;

use App\Models\Plan;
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
        $monthly = config('pdftools.stripe.prices.pro_monthly');
        $yearly = config('pdftools.stripe.prices.pro_yearly');
        $plan = filled($monthly) && filled($yearly)
            ? Plan::query()->where('is_active', true)
                ->where('stripe_price_monthly', $monthly)->where('stripe_price_yearly', $yearly)
                ->first()
            : null;

        return Inertia::render('Pricing', [
            'displayPrice' => $plan ? [
                'monthly' => $plan->price_monthly_cents,
                'yearly' => $plan->price_yearly_cents,
                'currency' => strtoupper($plan->currency),
            ] : config('pdftools.display_price'),
            'plans' => config('pdftools.plans', []),
            'prices' => [
                'pro_monthly' => 'pro_monthly',
                'pro_yearly' => 'pro_yearly',
            ],
        ]);
    }
}
