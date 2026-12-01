<?php

namespace App\Http\Controllers;

use App\Services\MetaOAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class MetaConnectionController extends Controller
{
    public function __construct(private readonly MetaOAuth $meta) {}

    /**
     * Send the customer to Meta to approve the platform app.
     */
    public function redirect(Request $request): RedirectResponse
    {
        abort_unless($this->meta->isConfigured(), 404);

        $state = Str::random(40);
        $redirectUri = route('meta.callback');

        $request->session()->put('meta_oauth_state', $state);
        $request->session()->put('meta_oauth_redirect', $redirectUri);

        return redirect()->away($this->meta->authorizationUrl($state, $redirectUri));
    }

    /**
     * Handle the return from Meta and connect a single Page automatically.
     */
    public function callback(Request $request): RedirectResponse
    {
        $expected = (string) $request->session()->pull('meta_oauth_state', '');
        $redirectUri = (string) $request->session()->pull('meta_oauth_redirect', route('meta.callback'));

        if ($expected === '' || ! hash_equals($expected, (string) $request->query('state'))) {
            return $this->failed($request, __('The Meta sign-in expired. Please try connecting again.'));
        }

        if ($request->query('error') !== null) {
            return $this->failed($request, __('Meta sign-in was cancelled.'));
        }

        $code = (string) $request->query('code', '');

        if ($code === '') {
            return $this->failed($request, __('Meta did not send an authorization code.'));
        }

        try {
            $pages = $this->meta->pagesFor($code, $redirectUri);
        } catch (Throwable $exception) {
            report($exception);

            return $this->failed($request, $exception->getMessage() ?: __('Meta sign-in failed.'));
        }

        if ($pages === []) {
            return $this->failed($request, __('No Facebook Pages were found on this Meta account.'));
        }

        if (count($pages) === 1) {
            return $this->connect($request, $pages[0]);
        }

        $request->session()->put('meta_oauth_pages', $pages);

        return to_route('meta.choose');
    }

    /**
     * Let the customer pick which Page to connect.
     */
    public function choose(Request $request): Response|RedirectResponse
    {
        $pages = (array) $request->session()->get('meta_oauth_pages', []);

        if ($pages === []) {
            return to_route('dashboard');
        }

        return Inertia::render('connect/Meta', [
            'pages' => collect($pages)
                ->map(fn (array $page): array => [
                    'id' => $page['id'],
                    'name' => $page['name'],
                    'instagram_username' => $page['instagram_username'] ?? null,
                ])
                ->values()
                ->all(),
        ]);
    }

    /**
     * Save the Page the customer picked.
     */
    public function select(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'page_id' => ['required', 'string', 'max:64'],
        ]);

        $pages = (array) $request->session()->get('meta_oauth_pages', []);
        $page = collect($pages)->firstWhere('id', $data['page_id']);

        if (! is_array($page)) {
            return $this->failed($request, __('That Page is no longer available. Please connect again.'));
        }

        /** @var array{id: string, name: string, access_token: string, instagram_id?: string|null, instagram_username?: string|null} $page */
        return $this->connect($request, $page);
    }

    /**
     * Store the connection and return the customer to their workspace.
     *
     * @param  array{id: string, name: string, access_token: string, instagram_id?: string|null, instagram_username?: string|null}  $page
     */
    private function connect(Request $request, array $page): RedirectResponse
    {
        $this->meta->connect($this->automationAccount($request), $page);

        $request->session()->forget('meta_oauth_pages');

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __(':page is connected.', ['page' => $page['name']]),
        ]);

        return redirect()->to($this->destination($request));
    }

    /**
     * Report a failed connection where the customer can retry.
     */
    private function failed(Request $request, string $message): RedirectResponse
    {
        Inertia::flash('toast', [
            'type' => 'error',
            'message' => $message,
        ]);

        return redirect()->to($this->destination($request));
    }

    /**
     * The workspace page the customer came from.
     */
    private function destination(Request $request): string
    {
        $user = $request->user();

        if ($user !== null && $user->hasToolAccess('facebook')) {
            return route('facebook.index');
        }

        return route('dashboard');
    }
}
