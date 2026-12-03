<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Services\WhatsAppClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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
     * Stream an inbound attachment through the Graph API.
     *
     * WhatsApp media URLs need the access token, so the browser cannot load
     * them directly. The bytes are proxied for the owning workspace instead.
     */
    public function media(Request $request, WhatsAppMessage $message): Response
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($message->profile_id === $profile->id, 404);
        abort_unless($message->direction === 'inbound', 404);

        $mediaId = $message->mediaId();

        abort_if($mediaId === null, 404);

        $account = $request->user();

        abort_unless($account instanceof User, 403);

        $file = app(WhatsAppClient::class)->mediaContents($account, $mediaId);

        abort_if($file === null, 404);

        $filename = preg_replace('/[^A-Za-z0-9._-]/', '-', $message->mediaFilename()) ?: 'whatsapp-media';

        return response($file['body'], 200, [
            'Content-Type' => $file['mime'],
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, max-age=3600',
        ]);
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
