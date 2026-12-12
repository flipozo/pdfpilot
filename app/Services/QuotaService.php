<?php

namespace App\Services;

use App\Models\ToolJob;
use App\Models\User;

class QuotaService
{
    public function __construct(protected PlanResolver $planResolver) {}

    /**
     * Check whether the user or guest can run the given tool.
     *
     * @return array{
     *     allowed: bool,
     *     status: int,
     *     reason: string|null,
     *     message: string|null,
     *     plan: string,
     *     limits: array<string, mixed>
     * }
     */
    public function check(string $toolTier, ?User $user, ?string $guestHash): array
    {
        $plan = $this->planResolver->resolve($user);
        $limits = $this->planResolver->limits($plan);

        if (! in_array($toolTier, $limits['tiers'], true)) {
            return [
                'allowed' => false,
                'status' => 403,
                'reason' => 'upgrade_required',
                'message' => 'This tool requires a Pro plan. Upgrade to unlock all 41 tools.',
                'plan' => $plan,
                'limits' => $limits,
            ];
        }

        if ($this->jobsToday($user, $guestHash) >= $limits['jobs_per_day']) {
            return [
                'allowed' => false,
                'status' => 429,
                'reason' => 'daily_limit',
                'message' => "You have reached your daily limit of {$limits['jobs_per_day']} jobs.",
                'plan' => $plan,
                'limits' => $limits,
            ];
        }

        if ($this->concurrentJobs($user, $guestHash) >= $limits['concurrent_jobs']) {
            return [
                'allowed' => false,
                'status' => 429,
                'reason' => 'concurrent_limit',
                'message' => "You already have {$limits['concurrent_jobs']} active job(s) running. Please wait for them to finish.",
                'plan' => $plan,
                'limits' => $limits,
            ];
        }

        return [
            'allowed' => true,
            'status' => 200,
            'reason' => null,
            'message' => null,
            'plan' => $plan,
            'limits' => $limits,
        ];
    }

    public function jobsToday(?User $user, ?string $guestHash): int
    {
        $query = ToolJob::query()->where('created_at', '>=', now()->startOfDay());

        if ($user !== null) {
            return $query->where('user_id', $user->id)->count();
        }

        if ($guestHash === null) {
            return 0;
        }

        return $query->where('guest_hash', $guestHash)->count();
    }

    public function concurrentJobs(?User $user, ?string $guestHash): int
    {
        $query = ToolJob::query()->whereIn('status', [ToolJob::STATUS_QUEUED, ToolJob::STATUS_PROCESSING]);

        if ($user !== null) {
            return $query->where('user_id', $user->id)->count();
        }

        if ($guestHash === null) {
            return 0;
        }

        return $query->where('guest_hash', $guestHash)->count();
    }
}
