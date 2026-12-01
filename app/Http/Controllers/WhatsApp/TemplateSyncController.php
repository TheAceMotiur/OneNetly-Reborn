<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppTemplate;
use App\Services\WhatsAppClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TemplateSyncController extends Controller
{
    /**
     * Copy approved/pending templates and their status from Meta.
     */
    public function __invoke(Request $request, WhatsAppClient $client): RedirectResponse
    {
        $account = $this->automationAccount($request);
        $profile = $account->workspaceProfile();

        $templates = $client->templates($account);

        if ($templates === []) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('No templates were returned. Check the business account ID and token.'),
            ]);

            return back();
        }

        $synced = 0;

        foreach ($templates as $template) {
            $name = (string) ($template['name'] ?? '');

            if ($name === '') {
                continue;
            }

            $language = (string) ($template['language'] ?? 'en_US');

            $body = collect((array) ($template['components'] ?? []))
                ->firstWhere('type', 'BODY');
            $header = collect((array) ($template['components'] ?? []))
                ->firstWhere('type', 'HEADER');
            $footer = collect((array) ($template['components'] ?? []))
                ->firstWhere('type', 'FOOTER');

            WhatsAppTemplate::query()->updateOrCreate(
                [
                    'profile_id' => $profile->id,
                    'name' => $name,
                    'language' => $language,
                ],
                [
                    'category' => strtolower((string) ($template['category'] ?? 'marketing')),
                    'status' => strtolower((string) ($template['status'] ?? 'pending')),
                    'header' => isset($header['text']) ? (string) $header['text'] : null,
                    'body' => (string) ($body['text'] ?? ''),
                    'footer' => isset($footer['text']) ? (string) $footer['text'] : null,
                ],
            );

            $synced++;
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __(':count template(s) synced from WhatsApp.', ['count' => $synced]),
        ]);

        return back();
    }
}
