<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class MetaOAuth
{
    /**
     * The permissions requested from the Page owner.
     *
     * @var list<string>
     */
    public const SCOPES = [
        'pages_show_list',
        'pages_messaging',
        'pages_manage_engagement',
        'pages_read_engagement',
        'instagram_basic',
        'instagram_manage_messages',
        'instagram_manage_comments',
        'business_management',
    ];

    /**
     * Whether the platform Meta app can start a sign-in.
     */
    public function isConfigured(): bool
    {
        return filled(setting('facebook_app_id')) && filled(setting('facebook_app_secret'));
    }

    /**
     * The Facebook sign-in dialog for the configured app.
     */
    public function authorizationUrl(string $state, string $redirectUri): string
    {
        return 'https://www.facebook.com/'.trim($this->version(), '/').'/dialog/oauth?'.http_build_query([
            'client_id' => (string) setting('facebook_app_id'),
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'response_type' => 'code',
            'scope' => implode(',', self::SCOPES),
        ]);
    }

    /**
     * Exchange the returned code for the Pages the owner manages.
     *
     * @return array<int, array{id: string, name: string, access_token: string, instagram_id: string|null, instagram_username: string|null}>
     */
    public function pagesFor(string $code, string $redirectUri): array
    {
        $token = $this->longLivedToken($this->exchangeCode($code, $redirectUri));

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(20)
            ->get($this->graphUrl('/me/accounts'), [
                'fields' => 'id,name,access_token,instagram_business_account{id,username}',
                'limit' => 100,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException((string) ($response->json('error.message') ?? __('Meta rejected the sign-in.')));
        }

        return collect((array) $response->json('data', []))
            ->filter(fn (mixed $page): bool => filled(data_get($page, 'id')) && filled(data_get($page, 'access_token')))
            ->map(fn (mixed $page): array => [
                'id' => (string) data_get($page, 'id'),
                'name' => (string) (data_get($page, 'name') ?? 'Facebook Page'),
                'access_token' => (string) data_get($page, 'access_token'),
                'instagram_id' => filled(data_get($page, 'instagram_business_account.id'))
                    ? (string) data_get($page, 'instagram_business_account.id')
                    : null,
                'instagram_username' => filled(data_get($page, 'instagram_business_account.username'))
                    ? (string) data_get($page, 'instagram_business_account.username')
                    : null,
            ])
            ->values()
            ->all();
    }

    /**
     * Store a Page, and its Instagram account when it has one, on the user.
     *
     * @param  array{id: string, name: string, access_token: string, instagram_id?: string|null, instagram_username?: string|null}  $page
     */
    public function connect(User $account, array $page): void
    {
        $instagramId = $page['instagram_id'] ?? null;

        $account->update([
            'facebook_enabled' => true,
            'facebook_page_id' => $page['id'],
            'facebook_page_name' => $page['name'],
            'facebook_page_access_token' => $page['access_token'],
            ...($instagramId !== null ? [
                'instagram_enabled' => true,
                'instagram_account_id' => $instagramId,
                'instagram_username' => $page['instagram_username'] ?? null,
                'instagram_access_token' => $page['access_token'],
            ] : []),
        ]);
    }

    /**
     * Turn the authorization code into a user access token.
     */
    private function exchangeCode(string $code, string $redirectUri): string
    {
        $response = Http::acceptJson()
            ->timeout(20)
            ->get($this->graphUrl('/oauth/access_token'), [
                'client_id' => (string) setting('facebook_app_id'),
                'client_secret' => (string) setting('facebook_app_secret'),
                'redirect_uri' => $redirectUri,
                'code' => $code,
            ]);

        if (! $response->successful() || blank($response->json('access_token'))) {
            throw new RuntimeException((string) ($response->json('error.message') ?? __('Meta did not return an access token.')));
        }

        return (string) $response->json('access_token');
    }

    /**
     * Trade the short-lived token for a long-lived one so Page tokens last.
     */
    private function longLivedToken(string $token): string
    {
        try {
            $response = Http::acceptJson()
                ->timeout(20)
                ->get($this->graphUrl('/oauth/access_token'), [
                    'grant_type' => 'fb_exchange_token',
                    'client_id' => (string) setting('facebook_app_id'),
                    'client_secret' => (string) setting('facebook_app_secret'),
                    'fb_exchange_token' => $token,
                ]);

            if ($response->successful() && filled($response->json('access_token'))) {
                return (string) $response->json('access_token');
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return $token;
    }

    /**
     * The Graph API version used by the app.
     */
    private function version(): string
    {
        return (string) (setting('facebook_graph_version') ?: 'v21.0');
    }

    /**
     * A Graph API URL for the configured version.
     */
    private function graphUrl(string $path): string
    {
        return 'https://graph.facebook.com/'.trim($this->version(), '/').$path;
    }
}
