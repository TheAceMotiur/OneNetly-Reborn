<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BudgetController extends Controller
{
    /**
     * Update the daily sending limit for the signed-in account.
     */
    public function update(Request $request): RedirectResponse
    {
        $account = $this->automationAccount($request);

        $data = $request->validate([
            'whatsapp_daily_limit' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        $account->update(['whatsapp_daily_limit' => $data['whatsapp_daily_limit']]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $data['whatsapp_daily_limit'] === 0
                ? __('Daily sending limit removed.')
                : __('Daily limit set to :limit messages.', ['limit' => $data['whatsapp_daily_limit']]),
        ]);

        return back();
    }
}
