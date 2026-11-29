<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PurchaseStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserAdminRequest;
use App\Models\Plan;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Show the list of users, searchable and filterable by account state.
     */
    public function index(Request $request): Response
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'filter' => ['nullable', 'string', Rule::in(['all', 'admins', 'paid', 'free'])],
        ]);

        $search = trim((string) ($data['search'] ?? ''));
        $filter = (string) ($data['filter'] ?? 'all');

        $activeSubscription = fn (Builder $query): Builder => $query
            ->where('status', PurchaseStatus::Completed)
            ->where(fn (Builder $inner) => $inner->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->whereHas('plan', fn (Builder $plan) => $plan->whereNotIn('plan_type', ['free', 'tool', 'bundle']));

        $users = User::query()
            ->select(['id', 'name', 'email', 'is_admin', 'email_verified_at', 'created_at'])
            ->withCount('profiles')
            ->with(['purchases' => fn ($query) => $query
                ->where('status', PurchaseStatus::Completed)
                ->where(fn (Builder $inner) => $inner->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->with('plan:id,name,plan_type')
                ->latest('id')])
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $inner) use ($search): void {
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->when($filter === 'admins', fn (Builder $query) => $query->where('is_admin', true))
            ->when($filter === 'paid', fn (Builder $query) => $query->whereHas('purchases', $activeSubscription))
            ->when($filter === 'free', fn (Builder $query) => $query->whereDoesntHave('purchases', $activeSubscription))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/users/Index', [
            'users' => $users->through(function (User $user): array {
                $purchase = $user->purchases->first(
                    fn (Purchase $purchase): bool => ! in_array($purchase->plan?->plan_type, ['tool', 'bundle'], true),
                );

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_admin' => $user->is_admin,
                    'email_verified_at' => $user->email_verified_at,
                    'created_at' => $user->created_at,
                    'pages' => $user->profiles_count,
                    'plan_id' => $purchase?->plan_id,
                    'plan_name' => $purchase?->plan?->name,
                    'plan_expires_at' => $purchase?->expires_at?->toIso8601String(),
                ];
            }),
            'plans' => Plan::query()
                ->where('is_active', true)
                ->orderBy('position')
                ->get(['id', 'name', 'plan_type']),
            'filters' => [
                'search' => $search,
                'filter' => $filter,
            ],
            'counts' => [
                'all' => User::query()->count(),
                'admins' => User::query()->where('is_admin', true)->count(),
                'paid' => User::query()->whereHas('purchases', $activeSubscription)->count(),
                'free' => User::query()->whereDoesntHave('purchases', $activeSubscription)->count(),
            ],
        ]);
    }

    /**
     * Grant or revoke admin access for the given user.
     */
    public function update(UpdateUserAdminRequest $request, User $user): RedirectResponse
    {
        $isAdmin = $request->boolean('is_admin');

        abort_if(
            $user->is_admin && ! $isAdmin && User::where('is_admin', true)->count() === 1,
            403,
            __('At least one administrator is required.'),
        );

        $user->is_admin = $isAdmin;
        $user->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $isAdmin
                ? __(':name is now an administrator.', ['name' => $user->name])
                : __(':name is no longer an administrator.', ['name' => $user->name]),
        ]);

        return back();
    }

    /**
     * Assign a plan to a user without a PayPal payment.
     */
    public function assignPlan(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where('is_active', true)],
        ]);

        /** @var Plan $plan */
        $plan = Plan::query()->findOrFail($data['plan_id']);

        if ($user->currentPlan()?->id === $plan->id) {
            Inertia::flash('toast', [
                'type' => 'info',
                'message' => __(':name already has the :plan plan.', ['name' => $user->name, 'plan' => $plan->name]),
            ]);

            return back();
        }

        $durationDays = $plan->durationDaysFor('monthly');

        $user->purchases()->create([
            'plan_id' => $plan->id,
            'status' => PurchaseStatus::Completed,
            'amount' => (float) $plan->price,
            'list_amount' => (float) $plan->price,
            'billing_cycle' => 'monthly',
            'currency' => $plan->currency,
            'payer_email' => $user->email,
            'payment_date' => now(),
            'expires_at' => $durationDays === null ? null : now()->addDays($durationDays),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('The :plan plan was assigned to :name.', ['plan' => $plan->name, 'name' => $user->name]),
        ]);

        return back();
    }
}
