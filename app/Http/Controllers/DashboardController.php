<?php

namespace App\Http\Controllers;

use App\Models\ToolJob;
use App\Services\PlanResolver;
use App\Services\QuotaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request, PlanResolver $planResolver, QuotaService $quotaService): Response
    {
        $user = $request->user();
        $plan = $planResolver->resolve($user);
        $limits = $planResolver->limits($plan);
        $subscription = $user->subscription('default');

        $recentJobs = $user->toolJobs()
            ->where('created_at', '>=', now()->subHours(24))
            ->latest()
            ->limit(20)
            ->get()
            ->map(function (ToolJob $job): array {
                $downloadUrl = ($job->status === ToolJob::STATUS_DONE && ! $job->isExpired())
                    ? URL::temporarySignedRoute('jobs.download', now()->addHour(), ['job' => $job->id])
                    : null;

                return [
                    'id' => $job->id,
                    'tool' => $job->tool,
                    'tool_name' => (string) config("pdftools.tools.{$job->tool}.name", $job->tool),
                    'status' => $job->status,
                    'output_name' => $job->output_name,
                    'download_url' => $downloadUrl,
                    'expires_at' => $job->expires_at?->toIso8601String(),
                    'created_at' => $job->created_at?->toIso8601String(),
                ];
            });

        return Inertia::render('Dashboard', [
            'plan' => $plan,
            'limits' => $limits,
            'usage' => [
                'jobs_today' => $quotaService->jobsToday($user, null),
                'concurrent_jobs' => $quotaService->concurrentJobs($user, null),
            ],
            'renewalDate' => $subscription?->asStripeSubscription()?->current_period_end
                ? date('Y-m-d', $subscription->asStripeSubscription()->current_period_end)
                : null,
            'recentJobs' => $recentJobs,
        ]);
    }
}
