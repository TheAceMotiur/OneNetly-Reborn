<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class ImpersonationController extends Controller
{
    /**
     * The session key holding the administrator who started viewing as the user.
     */
    public const SESSION_KEY = 'impersonator_id';

    /**
     * Sign in as a customer so an administrator can see their workspace.
     */
    public function store(Request $request, User $user): RedirectResponse
    {
        $admin = $request->user();

        abort_if($admin === null || ! $admin->is_admin, 403);
        abort_if($user->is_admin, 403, __('Administrator accounts cannot be viewed as another user.'));
        abort_if($admin->is($user), 403, __('You are already signed in as this account.'));
        abort_if(
            $request->session()->has(self::SESSION_KEY),
            403,
            __('Return to your own account before viewing another one.'),
        );

        $request->session()->put(self::SESSION_KEY, $admin->getKey());

        Auth::login($user);

        $request->session()->regenerate();

        Inertia::flash('toast', [
            'type' => 'info',
            'message' => __('You are now viewing the workspace of :name.', ['name' => $user->name]),
        ]);

        return redirect()->route('dashboard');
    }

    /**
     * Return to the administrator account that started the session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $adminId = $request->session()->get(self::SESSION_KEY);

        abort_if($adminId === null, 403);

        $admin = User::query()->whereKey($adminId)->first();

        abort_if($admin === null || ! $admin->is_admin, 403);

        $request->session()->forget(self::SESSION_KEY);

        Auth::login($admin);

        $request->session()->regenerate();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Welcome back, :name.', ['name' => $admin->name]),
        ]);

        return redirect()->route('admin.users.index');
    }
}
