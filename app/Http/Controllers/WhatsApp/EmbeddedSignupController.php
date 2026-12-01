<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Services\WhatsAppEmbeddedSignup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class EmbeddedSignupController extends Controller
{
    /**
     * Finish the Meta embedded signup for the signed-in workspace.
     */
    public function __invoke(Request $request, WhatsAppEmbeddedSignup $signup): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:4000'],
            'waba_id' => ['required', 'string', 'max:64'],
            'phone_number_id' => ['required', 'string', 'max:64'],
        ]);

        $result = $signup->connect(
            $this->automationAccount($request),
            $data['code'],
            $data['waba_id'],
            $data['phone_number_id'],
        );

        Inertia::flash('toast', [
            'type' => $result['ok'] ? 'success' : 'error',
            'message' => $result['message'],
        ]);

        return back();
    }
}
