<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\UsageMeter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UsageController extends Controller
{
    /**
     * Show this month's provider usage and the remaining allowance.
     */
    public function edit(Request $request, UsageMeter $meter): Response
    {
        $user = $request->user();

        return Inertia::render('settings/Usage', [
            'period' => now()->format('F Y'),
            'plan' => $user->currentPlan()?->name,
            'rows' => $meter->summary($user),
        ]);
    }
}
