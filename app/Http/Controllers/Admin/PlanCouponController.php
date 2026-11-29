<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlanCoupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PlanCouponController extends Controller
{
    /**
     * Show every subscription coupon.
     */
    public function index(): Response
    {
        return Inertia::render('admin/coupons/Index', [
            'coupons' => PlanCoupon::query()
                ->latest('id')
                ->get()
                ->map(fn (PlanCoupon $coupon): array => [
                    'id' => $coupon->id,
                    'code' => $coupon->code,
                    'type' => $coupon->type,
                    'value' => (float) $coupon->value,
                    'label' => $coupon->label(),
                    'max_uses' => $coupon->max_uses,
                    'used_count' => $coupon->used_count,
                    'expires_at' => $coupon->expires_at?->toDateString(),
                    'is_active' => $coupon->is_active,
                    'reason' => $coupon->unavailableReason(),
                ])
                ->all(),
            'types' => PlanCoupon::TYPES,
        ]);
    }

    /**
     * Create a subscription coupon.
     */
    public function store(Request $request): RedirectResponse
    {
        PlanCoupon::create($this->validated($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Coupon created.')]);

        return back();
    }

    /**
     * Update a subscription coupon.
     */
    public function update(Request $request, PlanCoupon $coupon): RedirectResponse
    {
        $coupon->update($this->validated($request, $coupon));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Coupon updated.')]);

        return back();
    }

    /**
     * Delete a subscription coupon.
     */
    public function destroy(PlanCoupon $coupon): RedirectResponse
    {
        $coupon->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Coupon deleted.')]);

        return back();
    }

    /**
     * Validate the coupon payload.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?PlanCoupon $coupon = null): array
    {
        $data = $request->validate([
            'code' => [
                'required', 'string', 'max:40', 'alpha_dash',
                Rule::unique('plan_coupons', 'code')->ignore($coupon?->id),
            ],
            'type' => ['required', 'string', Rule::in(array_keys(PlanCoupon::TYPES))],
            'value' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($data['type'] === PlanCoupon::TYPE_PERCENT && (float) $data['value'] > 100) {
            throw ValidationException::withMessages([
                'value' => __('A percentage discount cannot be more than 100%.'),
            ]);
        }

        $data['code'] = strtoupper($data['code']);
        $data['max_uses'] = $data['max_uses'] ?? null;
        $data['expires_at'] = $data['expires_at'] ?? null;
        $data['is_active'] = $request->boolean('is_active', $coupon?->is_active ?? true);

        return $data;
    }
}
