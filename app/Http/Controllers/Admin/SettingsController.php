<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiCredential;
use App\Services\PaymentGatewayTester;
use App\Services\SettingsService;
use App\Support\AdSense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    /**
     * Show one settings group, chosen from the admin sidebar submenu.
     */
    public function edit(Request $request, SettingsService $settings): Response
    {
        $groups = (array) config('settings.groups', []);
        $activeGroup = (string) ($request->route('group') ?? 'general');

        abort_unless(array_key_exists($activeGroup, $groups), 404);

        $values = $settings->all();
        $mailPasswordSet = filled($values['mail_password'] ?? null);
        $values['mail_password'] = '';
        $textbeeKeySet = filled($values['textbee_api_key'] ?? null);
        $values['textbee_api_key'] = '';
        $textbeeWebhookSet = filled($values['textbee_webhook_secret'] ?? null);
        $values['textbee_webhook_secret'] = '';
        $twilioTokenSet = filled($values['twilio_auth_token'] ?? null);
        $values['twilio_auth_token'] = '';
        $vonageSecretSet = filled($values['vonage_api_secret'] ?? null);
        $values['vonage_api_secret'] = '';
        $whatsappVerifyToken = (string) ($values['whatsapp_verify_token'] ?? '');
        $whatsappVerifyTokenSet = filled($whatsappVerifyToken);
        $values['whatsapp_verify_token'] = '';
        $whatsappAppSecretSet = filled($values['whatsapp_app_secret'] ?? null);
        $values['whatsapp_app_secret'] = '';
        $facebookVerifyToken = (string) ($values['facebook_verify_token'] ?? '');
        $facebookVerifyTokenSet = filled($facebookVerifyToken);
        $values['facebook_verify_token'] = '';
        $facebookAppSecretSet = filled($values['facebook_app_secret'] ?? null);
        $values['facebook_app_secret'] = '';
        $instagramVerifyToken = (string) ($values['instagram_verify_token'] ?? '');
        $instagramVerifyTokenSet = filled($instagramVerifyToken);
        $values['instagram_verify_token'] = '';
        $instagramAppSecretSet = filled($values['instagram_app_secret'] ?? null);
        $values['instagram_app_secret'] = '';
        $twitterClientSecretSet = filled($values['twitter_client_secret'] ?? null);
        $values['twitter_client_secret'] = '';
        $stripeSecretSet = filled($values['stripe_secret_key'] ?? null);
        $values['stripe_secret_key'] = '';
        $stripeWebhookSet = filled($values['stripe_webhook_secret'] ?? null);
        $values['stripe_webhook_secret'] = '';
        $squareTokenSet = filled($values['square_access_token'] ?? null);
        $values['square_access_token'] = '';
        $squareSignatureKeySet = filled($values['square_webhook_signature_key'] ?? null);
        $values['square_webhook_signature_key'] = '';
        $paddleApiKeySet = filled($values['paddle_api_key'] ?? null);
        $values['paddle_api_key'] = '';
        $paddleWebhookSet = filled($values['paddle_webhook_secret'] ?? null);
        $values['paddle_webhook_secret'] = '';
        $paypalClientSecretSet = filled($values['paypal_client_secret'] ?? null);
        $values['paypal_client_secret'] = '';

        return Inertia::render('admin/settings/Index', [
            'groups' => $groups,
            'activeGroup' => $activeGroup,
            'settings' => $values,
            'mailPasswordSet' => $mailPasswordSet,
            'textbeeKeySet' => $textbeeKeySet,
            'textbeeWebhookSet' => $textbeeWebhookSet,
            'twilioTokenSet' => $twilioTokenSet,
            'vonageSecretSet' => $vonageSecretSet,
            'whatsappVerifyTokenSet' => $whatsappVerifyTokenSet,
            'whatsappVerifyToken' => $whatsappVerifyToken,
            'whatsappAppSecretSet' => $whatsappAppSecretSet,
            'facebookVerifyTokenSet' => $facebookVerifyTokenSet,
            'facebookVerifyToken' => $facebookVerifyToken,
            'facebookAppSecretSet' => $facebookAppSecretSet,
            'instagramVerifyTokenSet' => $instagramVerifyTokenSet,
            'instagramVerifyToken' => $instagramVerifyToken,
            'instagramAppSecretSet' => $instagramAppSecretSet,
            'twitterClientSecretSet' => $twitterClientSecretSet,
            'stripeSecretSet' => $stripeSecretSet,
            'stripeWebhookSet' => $stripeWebhookSet,
            'squareTokenSet' => $squareTokenSet,
            'squareSignatureKeySet' => $squareSignatureKeySet,
            'paddleApiKeySet' => $paddleApiKeySet,
            'paddleWebhookSet' => $paddleWebhookSet,
            'paypalClientSecretSet' => $paypalClientSecretSet,
            'aiCredentials' => AiCredential::query()
                ->ordered()
                ->get()
                ->map(fn (AiCredential $credential): array => [
                    'id' => $credential->id,
                    'provider' => $credential->provider,
                    'label' => $credential->label,
                    'models' => $credential->modelList(),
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
     * Check the saved credentials for one payment gateway.
     */
    public function testPayment(Request $request, PaymentGatewayTester $tester): RedirectResponse
    {
        $data = $request->validate([
            'provider' => ['required', 'string', Rule::in(['paypal', 'stripe', 'paddle', 'square'])],
        ]);

        $result = $tester->test($data['provider']);

        Inertia::flash('toast', [
            'type' => $result['ok'] ? 'success' : 'error',
            'message' => $result['message'],
        ]);

        return back();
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

        if (blank($data['twilio_auth_token'] ?? null)) {
            unset($data['twilio_auth_token']);
        }

        if (blank($data['vonage_api_secret'] ?? null)) {
            unset($data['vonage_api_secret']);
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

        foreach ([
            'stripe_secret_key',
            'stripe_webhook_secret',
            'square_access_token',
            'square_webhook_signature_key',
            'paddle_api_key',
            'paddle_webhook_secret',
            'paypal_client_secret',
        ] as $secretKey) {
            if (blank($data[$secretKey] ?? null)) {
                unset($data[$secretKey]);
            }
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
