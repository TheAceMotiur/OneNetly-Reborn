<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\AccountEraser;
use App\Services\PersonalDataExporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class DataController extends Controller
{
    /**
     * Show the data export and account deletion controls.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();

        $profiles = $user->profiles()->get();

        return Inertia::render('settings/Data', [
            'summary' => [
                'profiles' => $profiles->count(),
                'orders' => Order::query()
                    ->whereIn('profile_id', $profiles->pluck('id'))
                    ->count(),
                'subscribers' => $profiles->sum(fn ($profile): int => $profile->subscribers()->count()),
            ],
            'export_url' => route('data.export'),
        ]);
    }

    /**
     * Download everything the account owns as JSON.
     */
    public function export(Request $request): JsonResponse
    {
        $user = $request->user();

        $filename = 'onenetly-data-'
            .Str::slug($user->name !== '' ? $user->name : 'account')
            .'-'.now()->format('Y-m-d').'.json';

        return response()->json(
            app(PersonalDataExporter::class)->for($user),
            200,
            ['Content-Disposition' => 'attachment; filename="'.$filename.'"'],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES,
        );
    }

    /**
     * Close the account and remove the customer's personal data.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
            'confirm' => ['required', 'in:DELETE'],
        ], [
            'confirm.in' => __('Type DELETE to confirm.'),
        ]);

        $user = $request->user();

        Auth::logout();

        app(AccountEraser::class)->erase($user);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
