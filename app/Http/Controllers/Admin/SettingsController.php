<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiCredential;
use App\Services\SettingsService;
use App\Support\AdSense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    /**
     * Show every application setting, grouped for the admin screen.
     */
    public function edit(SettingsService $settings): Response
    {
        $values = $settings->all();
        $mailPasswordSet = filled($values['mail_password'] ?? null);
        $values['mail_password'] = '';
        $textbeeKeySet = filled($values['textbee_api_key'] ?? null);
        $values['textbee_api_key'] = '';
        $textbeeWebhookSet = filled($values['textbee_webhook_secret'] ?? null);
        $values['textbee_webhook_secret'] = '';
        $whatsappVerifyTokenSet = filled($values['whatsapp_verify_token'] ?? null);
        $values['whatsapp_verify_token'] = '';
        $whatsappAppSecretSet = filled($values['whatsapp_app_secret'] ?? null);
        $values['whatsapp_app_secret'] = '';
        $facebookVerifyTokenSet = filled($values['facebook_verify_token'] ?? null);
        $values['facebook_verify_token'] = '';
        $facebookAppSecretSet = filled($values['facebook_app_secret'] ?? null);
        $values['facebook_app_secret'] = '';
        $instagramVerifyTokenSet = filled($values['instagram_verify_token'] ?? null);
        $values['instagram_verify_token'] = '';
        $instagramAppSecretSet = filled($values['instagram_app_secret'] ?? null);
        $values['instagram_app_secret'] = '';
        $twitterClientSecretSet = filled($values['twitter_client_secret'] ?? null);
        $values['twitter_client_secret'] = '';
        $googleAiKeySet = filled($values['google_ai_api_key'] ?? null);
        $values['google_ai_api_key'] = '';
        $openRouterKeySet = filled($values['openrouter_api_key'] ?? null);
        $values['openrouter_api_key'] = '';

        return Inertia::render('admin/settings/Index', [
            'groups' => config('settings.groups'),
            'settings' => $values,
            'mailPasswordSet' => $mailPasswordSet,
            'textbeeKeySet' => $textbeeKeySet,
            'textbeeWebhookSet' => $textbeeWebhookSet,
            'whatsappVerifyTokenSet' => $whatsappVerifyTokenSet,
            'whatsappAppSecretSet' => $whatsappAppSecretSet,
            'facebookVerifyTokenSet' => $facebookVerifyTokenSet,
            'facebookAppSecretSet' => $facebookAppSecretSet,
            'instagramVerifyTokenSet' => $instagramVerifyTokenSet,
            'instagramAppSecretSet' => $instagramAppSecretSet,
            'twitterClientSecretSet' => $twitterClientSecretSet,
            'googleAiKeySet' => $googleAiKeySet,
            'openRouterKeySet' => $openRouterKeySet,
            'aiCredentials' => AiCredential::query()
                ->ordered()
                ->get()
                ->map(fn (AiCredential $credential): array => [
                    'id' => $credential->id,
                    'provider' => $credential->provider,
                    'label' => $credential->label,
                    'model' => $credential->model,
                    'masked_key' => $credential->maskedKey(),
                    'is_frozen' => $credential->isFrozen(),
                    'frozen_until' => $credential->frozen_until?->toIso8601String(),
                    'frozen_reason' => $credential->frozen_reason,
                    'last_error' => $credential->last_error,
                    'last_used_at' => $credential->last_used_at?->toIso8601String(),
                    'position' => $credential->position,
                ])
                ->values()
                ->all(),
        ]);
    }

    /**
     * Persist the submitted settings.
     */
    public function update(Request $request, SettingsService $settings): RedirectResponse
    {
        $definitions = (array) config('settings.settings', []);

        $rules = [];

        foreach ($definitions as $key => $definition) {
            $rules[$key] = $definition['rules'] ?? ['nullable', 'string'];
        }

        $data = $request->validate($rules);

        if (filled($data['adsense_client'] ?? null)) {
            $publisher = AdSense::clientIdFrom((string) $data['adsense_client']);

            if ($publisher === null) {
                throw ValidationException::withMessages([
                    'adsense_client' => __('Paste the ca-pub- publisher ID from AdSense, such as ca-pub-1234567890123456.'),
                ]);
            }

            $data['adsense_client'] = $publisher;
        }

        if (blank($data['mail_password'] ?? null)) {
            unset($data['mail_password']);
        }

        if (blank($data['textbee_api_key'] ?? null)) {
            unset($data['textbee_api_key']);
        }

        if (blank($data['textbee_webhook_secret'] ?? null)) {
            unset($data['textbee_webhook_secret']);
        }

        if (blank($data['whatsapp_verify_token'] ?? null)) {
            unset($data['whatsapp_verify_token']);
        }

        if (blank($data['whatsapp_app_secret'] ?? null)) {
            unset($data['whatsapp_app_secret']);
        }

        if (blank($data['facebook_verify_token'] ?? null)) {
            unset($data['facebook_verify_token']);
        }

        if (blank($data['facebook_app_secret'] ?? null)) {
            unset($data['facebook_app_secret']);
        }

        if (blank($data['instagram_verify_token'] ?? null)) {
            unset($data['instagram_verify_token']);
        }

        if (blank($data['instagram_app_secret'] ?? null)) {
            unset($data['instagram_app_secret']);
        }

        if (blank($data['twitter_client_secret'] ?? null)) {
            unset($data['twitter_client_secret']);
        }

        if (blank($data['google_ai_api_key'] ?? null)) {
            unset($data['google_ai_api_key']);
        }

        if (blank($data['openrouter_api_key'] ?? null)) {
            unset($data['openrouter_api_key']);
        }

        foreach ($definitions as $key => $definition) {
            if (($definition['type'] ?? 'string') === 'boolean') {
                $data[$key] = $request->boolean($key);
            }
        }

        $settings->setMany($data);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Settings updated.'),
        ]);

        return back();
    }
}
