<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppMessage;
use App\Services\WhatsAppClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MessageController extends Controller
{
    /**
     * Star or unstar one message.
     */
    public function update(Request $request, WhatsAppMessage $message): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($message->profile_id === $profile->id, 404);

        $data = $request->validate([
            'is_starred' => ['sometimes', 'boolean'],
        ]);

        $message->update($data);

        return back();
    }

    /**
     * Delete one message from the conversation history.
     */
    public function destroy(Request $request, WhatsAppMessage $message): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($message->profile_id === $profile->id, 404);

        $message->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Message deleted.')]);

        return back();
    }

    /**
     * Send a failed outbound message again.
     */
    public function retry(Request $request, WhatsAppMessage $message): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($message->profile_id === $profile->id, 404);
        abort_unless($message->channel === 'whatsapp', 422);
        abort_unless($message->direction === 'outbound' && $message->status === 'failed', 422);

        $client = app(WhatsAppClient::class);

        $retried = filled($message->template_name)
            ? $client->sendTemplate(
                $profile,
                $message->contact_phone,
                (string) $message->template_name,
                (string) data_get($message->meta, 'template.language.code', 'en_US'),
                [],
                $message->contact_name,
            )
            : $client->sendText(
                $profile,
                $message->contact_phone,
                (string) $message->body,
                $message->contact_name,
            );

        Inertia::flash('toast', [
            'type' => $retried?->wasSent() ? 'success' : 'error',
            'message' => $retried?->wasSent()
                ? __('Message sent again.')
                : __('The message could not be sent. Check your WhatsApp connection.'),
        ]);

        return back();
    }
}
