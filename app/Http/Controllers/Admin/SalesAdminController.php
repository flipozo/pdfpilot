<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\CreditLedger;
use App\Models\CreditPack;
use App\Models\MemberPlan;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\RegionalPrice;
use App\Models\TaxRate;
use App\Models\User;
use App\Rules\ValidCurrency;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SalesAdminController extends Controller
{
    public function storePlan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['nullable', 'string', 'max:80', Rule::unique('plans', 'slug')],
            'description' => ['nullable', 'string', 'max:500'],
            'price_monthly_cents' => ['required', 'integer', 'min:0'],
            'price_yearly_cents' => ['required', 'integer', 'min:0'],
            'currency' => ['required', 'string', 'size:3', new ValidCurrency],
            'stripe_price_monthly' => ['nullable', 'string', 'max:120'],
            'stripe_price_yearly' => ['nullable', 'string', 'max:120'],
            'jobs_per_day' => ['required', 'integer', 'min:1'],
            'max_file_size_mb' => ['required', 'integer', 'min:1'],
            'max_files_per_job' => ['required', 'integer', 'min:1'],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
        ]);

        $plan = Plan::query()->create([
            ...$validated,
            'slug' => Str::slug(($validated['slug'] ?? null) ?: $validated['name']),
            'currency' => strtoupper($validated['currency']),
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'is_featured' => (bool) ($validated['is_featured'] ?? false),
        ]);

        activity('admin')->causedBy($request->user())->withProperties(['target' => $plan->slug])->log('sales.plan_created');

        return response()->json(['ok' => true, 'plan' => $plan], 201);
    }

    public function updatePlan(Request $request, Plan $plan): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['nullable', 'string', 'max:80', Rule::unique('plans', 'slug')->ignore($plan->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'price_monthly_cents' => ['required', 'integer', 'min:0'],
            'price_yearly_cents' => ['required', 'integer', 'min:0'],
            'currency' => ['required', 'string', 'size:3', new ValidCurrency],
            'stripe_price_monthly' => ['nullable', 'string', 'max:120'],
            'stripe_price_yearly' => ['nullable', 'string', 'max:120'],
            'jobs_per_day' => ['required', 'integer', 'min:1'],
            'max_file_size_mb' => ['required', 'integer', 'min:1'],
            'max_files_per_job' => ['required', 'integer', 'min:1'],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
        ]);

        $plan->update([
            ...$validated,
            'slug' => Str::slug(($validated['slug'] ?? null) ?: $validated['name']),
            'currency' => strtoupper($validated['currency']),
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'is_featured' => (bool) ($validated['is_featured'] ?? false),
        ]);

        activity('admin')->causedBy($request->user())->withProperties(['target' => $plan->slug])->log('sales.plan_updated');

        return response()->json(['ok' => true, 'plan' => $plan->fresh()]);
    }

    public function destroyPlan(Request $request, Plan $plan): JsonResponse
    {
        $slug = $plan->slug;
        $plan->delete();
        activity('admin')->causedBy($request->user())->withProperties(['target' => $slug])->log('sales.plan_deleted');

        return response()->json(['ok' => true]);
    }

    public function assignMemberPlan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'billing_cycle' => ['required', 'string', 'in:monthly,yearly,lifetime'],
            'status' => ['required', 'string', 'in:active,trialing,canceled,expired'],
        ]);

        $endsAt = match ($validated['billing_cycle']) {
            'monthly' => now()->addMonth(),
            'yearly' => now()->addYear(),
            default => null,
        };

        $memberPlan = MemberPlan::query()->create([
            'user_id' => $validated['user_id'],
            'plan_id' => $validated['plan_id'],
            'billing_cycle' => $validated['billing_cycle'],
            'status' => $validated['status'],
            'starts_at' => now(),
            'ends_at' => $endsAt,
        ]);

        activity('admin')->causedBy($request->user())->withProperties(['target' => "user:{$validated['user_id']}"])->log('sales.member_plan_assigned');

        return response()->json(['ok' => true, 'member_plan' => $memberPlan->load(['user:id,name,email', 'plan:id,name,slug'])], 201);
    }

    public function updateMemberPlanStatus(Request $request, MemberPlan $memberPlan): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:active,trialing,canceled,expired'],
        ]);

        $memberPlan->update(['status' => $validated['status']]);

        return response()->json(['ok' => true, 'status' => $memberPlan->status]);
    }

    public function destroyMemberPlan(MemberPlan $memberPlan): JsonResponse
    {
        $memberPlan->delete();

        return response()->json(['ok' => true]);
    }

    public function storeCreditPack(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'credits' => ['required', 'integer', 'min:1'],
            'price_cents' => ['required', 'integer', 'min:0'],
            'currency' => ['required', 'string', 'size:3', new ValidCurrency],
            'stripe_price_id' => ['nullable', 'string', 'max:120'],
            'is_active' => ['boolean'],
        ]);

        $pack = CreditPack::query()->create([
            ...$validated,
            'currency' => strtoupper($validated['currency']),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        activity('admin')->causedBy($request->user())->withProperties(['target' => $pack->name])->log('sales.credit_pack_created');

        return response()->json(['ok' => true, 'pack' => $pack], 201);
    }

    public function destroyCreditPack(CreditPack $pack): JsonResponse
    {
        $pack->delete();

        return response()->json(['ok' => true]);
    }

    public function adjustCredits(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'delta' => ['required', 'integer', 'not_in:0'],
            'reason' => ['required', 'string', 'max:160'],
            'reference' => ['nullable', 'string', 'max:160'],
        ]);

        $entry = DB::transaction(function () use ($validated, $request): CreditLedger {
            /** @var User $user */
            $user = User::query()->lockForUpdate()->findOrFail($validated['user_id']);
            $newBalance = max(0, (int) $user->credits + (int) $validated['delta']);
            $user->forceFill(['credits' => $newBalance])->save();

            return CreditLedger::query()->create([
                'user_id' => $user->id,
                'delta' => (int) $validated['delta'],
                'balance_after' => $newBalance,
                'reason' => $validated['reason'],
                'reference' => $validated['reference'] ?? null,
                'created_by' => $request->user()?->id,
            ]);
        });

        activity('admin')->causedBy($request->user())->withProperties([
            'target' => "user:{$validated['user_id']}",
            'delta' => $validated['delta'],
            'balance_after' => $entry->balance_after,
        ])->log('sales.credits_adjusted');

        return response()->json([
            'ok' => true,
            'entry' => $entry->load('user:id,name,email,credits'),
        ], 201);
    }

    public function storeCoupon(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:60', Rule::unique('coupons', 'code')],
            'priority' => ['nullable', 'integer', 'min:0'],
            'discount_type' => ['required', 'string', 'in:percent,fixed'],
            'discount_value' => ['required', 'integer', 'min:1'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['boolean'],
        ]);

        $coupon = Coupon::query()->create([
            ...$validated,
            'code' => strtoupper($validated['code']),
            'priority' => (int) ($validated['priority'] ?? 0),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        activity('admin')->causedBy($request->user())->withProperties(['target' => $coupon->code])->log('sales.coupon_created');

        return response()->json(['ok' => true, 'coupon' => $coupon], 201);
    }

    public function updateCoupon(Request $request, Coupon $coupon): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:60', Rule::unique('coupons', 'code')->ignore($coupon->id)],
            'priority' => ['nullable', 'integer', 'min:0'],
            'discount_type' => ['required', 'string', 'in:percent,fixed'],
            'discount_value' => ['required', 'integer', 'min:1'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['boolean'],
        ]);

        $coupon->update([
            ...$validated,
            'code' => strtoupper($validated['code']),
            'priority' => (int) ($validated['priority'] ?? 0),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        activity('admin')->causedBy($request->user())->withProperties(['target' => $coupon->code])->log('sales.coupon_updated');

        return response()->json(['ok' => true, 'coupon' => $coupon->fresh()]);
    }

    public function toggleCoupon(Coupon $coupon): JsonResponse
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);

        return response()->json(['ok' => true, 'is_active' => $coupon->is_active]);
    }

    public function destroyCoupon(Coupon $coupon): JsonResponse
    {
        $coupon->delete();

        return response()->json(['ok' => true]);
    }

    public function storeRegionalPrice(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'country_code' => ['required', 'string', 'size:2'],
            'currency' => ['required', 'string', 'size:3', new ValidCurrency],
            'price_monthly_cents' => ['required', 'integer', 'min:0'],
            'price_yearly_cents' => ['required', 'integer', 'min:0'],
        ]);

        $regional = RegionalPrice::query()->updateOrCreate(
            [
                'plan_id' => $validated['plan_id'],
                'country_code' => strtoupper($validated['country_code']),
            ],
            [
                'currency' => strtoupper($validated['currency']),
                'price_monthly_cents' => $validated['price_monthly_cents'],
                'price_yearly_cents' => $validated['price_yearly_cents'],
                'is_active' => true,
            ],
        );

        return response()->json(['ok' => true, 'regional' => $regional->load('plan:id,name')], 201);
    }

    public function destroyRegionalPrice(RegionalPrice $regionalPrice): JsonResponse
    {
        $regionalPrice->delete();

        return response()->json(['ok' => true]);
    }

    public function storeTaxRate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'rate_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'is_inclusive' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        $tax = TaxRate::query()->create([
            'name' => $validated['name'],
            'country_code' => isset($validated['country_code']) ? strtoupper($validated['country_code']) : null,
            'rate_percent' => $validated['rate_percent'],
            'is_inclusive' => (bool) ($validated['is_inclusive'] ?? false),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return response()->json(['ok' => true, 'tax' => $tax], 201);
    }

    public function destroyTaxRate(TaxRate $taxRate): JsonResponse
    {
        $taxRate->delete();

        return response()->json(['ok' => true]);
    }

    public function storePayment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'plan_id' => ['nullable', 'integer', 'exists:plans,id'],
            'credit_pack_id' => ['nullable', 'integer', 'exists:credit_packs,id'],
            'amount_cents' => ['required', 'integer', 'min:0'],
            'currency' => ['required', 'string', 'size:3', new ValidCurrency],
            'status' => ['required', 'string', 'in:pending,paid,refunded,failed'],
            'provider' => ['required', 'string', 'in:manual,stripe'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $payment = Payment::query()->create([
            ...$validated,
            'currency' => strtoupper($validated['currency']),
        ]);

        if ($payment->status === 'paid') {
            $this->fulfillPayment($payment, $request->user()?->id);
        }

        activity('admin')->causedBy($request->user())->withProperties([
            'target' => "payment:{$payment->id}",
            'status' => $payment->status,
            'amount_cents' => $payment->amount_cents,
        ])->log('sales.payment_recorded');

        return response()->json([
            'ok' => true,
            'payment' => $payment->load(['user:id,name,email', 'plan:id,name', 'creditPack:id,name,credits']),
        ], 201);
    }

    public function updatePaymentStatus(Request $request, Payment $payment): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:pending,paid,refunded,failed'],
        ]);

        $previous = $payment->status;
        $payment->update(['status' => $validated['status']]);

        if ($previous !== 'paid' && $payment->status === 'paid') {
            $this->fulfillPayment($payment, $request->user()?->id);
        }

        activity('admin')->causedBy($request->user())->withProperties([
            'target' => "payment:{$payment->id}",
            'from' => $previous,
            'to' => $payment->status,
        ])->log('sales.payment_status_updated');

        return response()->json(['ok' => true, 'status' => $payment->status]);
    }

    public function destroyPayment(Payment $payment): JsonResponse
    {
        $payment->delete();

        return response()->json(['ok' => true]);
    }

    protected function fulfillPayment(Payment $payment, ?int $actorId): void
    {
        if (! $payment->user_id) {
            return;
        }

        if ($payment->plan_id) {
            MemberPlan::query()->create([
                'user_id' => $payment->user_id,
                'plan_id' => $payment->plan_id,
                'status' => 'active',
                'billing_cycle' => 'monthly',
                'starts_at' => now(),
                'ends_at' => now()->addMonth(),
            ]);
        }

        if ($payment->credit_pack_id) {
            $pack = CreditPack::query()->find($payment->credit_pack_id);
            $user = User::query()->find($payment->user_id);
            if ($pack && $user) {
                $newBalance = (int) $user->credits + (int) $pack->credits;
                $user->forceFill(['credits' => $newBalance])->save();

                CreditLedger::query()->create([
                    'user_id' => $user->id,
                    'delta' => (int) $pack->credits,
                    'balance_after' => $newBalance,
                    'reason' => "Credit pack: {$pack->name}",
                    'reference' => "payment:{$payment->id}",
                    'created_by' => $actorId,
                ]);
            }
        }
    }
}
