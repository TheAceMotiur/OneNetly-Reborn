<?php

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function enableAi(string $provider = 'google'): void
{
    app(SettingsService::class)->setMany([
        'ai_enabled' => true,
        'ai_provider' => $provider,
        'google_ai_api_key' => $provider === 'google' ? 'google-key' : '',
        'google_ai_model' => 'gemini-2.5-flash',
        'openrouter_api_key' => $provider === 'openrouter' ? 'router-key' : '',
        'openrouter_model' => 'google/gemini-2.5-flash',
    ]);
}

test('the assistant flag is shared only once it is enabled', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('ai', false));

    enableAi();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('ai', true));
});

test('guests cannot use the assistant', function () {
    $this->postJson(route('ai.assist'), [
        'feature' => 'bio',
        'instruction' => 'Write a bio',
    ])->assertUnauthorized();
});

test('the assistant reports when it is not enabled', function () {
    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.assist'), [
            'feature' => 'bio',
            'instruction' => 'Write a bio',
        ])
        ->assertStatus(503)
        ->assertJsonStructure(['message']);

    Http::assertNothingSent();
});

test('google ai studio receives the prompt and returns the text', function () {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                ['content' => ['parts' => [['text' => 'Designer in Doha.']]]],
            ],
        ]),
    ]);

    enableAi('google');

    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.assist'), [
            'feature' => 'bio',
            'instruction' => 'Write a short bio',
            'context' => ['name' => 'Ada'],
        ])
        ->assertOk()
        ->assertJson([
            'text' => 'Designer in Doha.',
            'subject' => null,
        ]);

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'models/gemini-2.5-flash:generateContent')
        && $request->hasHeader('x-goog-api-key', 'google-key')
        && $request['systemInstruction']['parts'][0]['text'] !== ''
        && str_contains((string) $request['contents'][0]['parts'][0]['text'], 'Ada'));
});

test('openrouter receives the prompt with its bearer token', function () {
    Http::fake([
        'openrouter.ai/*' => Http::response([
            'choices' => [
                ['message' => ['content' => 'Our lunch menu is ready.']],
            ],
        ]),
    ]);

    enableAi('openrouter');

    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.assist'), [
            'feature' => 'whatsapp_reply',
            'instruction' => 'Reply to a menu question',
        ])
        ->assertOk()
        ->assertJson(['text' => 'Our lunch menu is ready.']);

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer router-key')
        && $request['model'] === 'google/gemini-2.5-flash'
        && $request['messages'][0]['role'] === 'system'
        && $request['messages'][1]['role'] === 'user');
});

test('only the selected provider is called', function () {
    Http::fake([
        'openrouter.ai/*' => Http::response([
            'choices' => [['message' => ['content' => 'From OpenRouter.']]],
        ]),
        'generativelanguage.googleapis.com/*' => Http::response(['candidates' => []]),
    ]);

    enableAi('openrouter');

    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.assist'), [
            'feature' => 'bio',
            'instruction' => 'Write a bio',
        ])
        ->assertOk()
        ->assertJson(['text' => 'From OpenRouter.']);

    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'generativelanguage.googleapis.com'));
});

test('an email draft is split into a subject and a body', function () {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                ['content' => ['parts' => [['text' => "Subject: Weekend menu\n\nJoin us for the new menu this Friday."]]]],
            ],
        ]),
    ]);

    enableAi('google');

    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.assist'), [
            'feature' => 'email_campaign',
            'instruction' => 'Announce the weekend menu',
        ])
        ->assertOk()
        ->assertJson([
            'subject' => 'Weekend menu',
            'text' => 'Join us for the new menu this Friday.',
        ]);
});

test('the daily limit stops further requests', function () {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                ['content' => ['parts' => [['text' => 'Hello.']]]],
            ],
        ]),
    ]);

    enableAi('google');
    app(SettingsService::class)->set('ai_daily_limit', 1);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('ai.assist'), ['feature' => 'bio', 'instruction' => 'One'])
        ->assertOk();

    $this->actingAs($user)
        ->postJson(route('ai.assist'), ['feature' => 'bio', 'instruction' => 'Two'])
        ->assertStatus(429)
        ->assertJsonStructure(['message']);
});

test('administrators are not capped by the daily limit', function () {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                ['content' => ['parts' => [['text' => 'Hello.']]]],
            ],
        ]),
    ]);

    enableAi('google');
    app(SettingsService::class)->set('ai_daily_limit', 1);

    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->postJson(route('ai.assist'), ['feature' => 'bio', 'instruction' => 'One'])
        ->assertOk();

    $this->actingAs($admin)
        ->postJson(route('ai.assist'), ['feature' => 'bio', 'instruction' => 'Two'])
        ->assertOk();
});

test('a provider failure returns a readable error', function () {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(['error' => ['code' => 400]], 400),
    ]);

    enableAi('google');

    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.assist'), [
            'feature' => 'inbox_reply',
            'instruction' => 'Answer a delivery question',
        ])
        ->assertStatus(502)
        ->assertJsonStructure(['message']);
});

test('unsupported features and empty instructions are rejected', function () {
    enableAi('google');

    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.assist'), [
            'feature' => 'translate',
            'instruction' => '',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['feature', 'instruction']);
});
