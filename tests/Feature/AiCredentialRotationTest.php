<?php

use App\Models\AiCredential;
use App\Models\User;
use App\Services\Ai\AiRequestFailed;
use App\Services\SettingsService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Turn the assistant on without the legacy key settings.
 */
function aiRotationOn(): void
{
    app(SettingsService::class)->setMany([
        'ai_enabled' => true,
        'ai_provider' => 'google',
        'google_ai_api_key' => null,
        'openrouter_api_key' => null,
    ]);
}

/**
 * One saved key in the rotation.
 */
function aiRotationKey(string $provider, string $key, ?string $model = null, int $position = 0): AiCredential
{
    return AiCredential::query()->create([
        'provider' => $provider,
        'label' => ucfirst($provider),
        'model' => $model,
        'api_key' => $key,
        'position' => $position,
    ]);
}

/**
 * A Gemini daily-quota rejection.
 *
 * @return array<string, mixed>
 */
function aiDailyQuotaBody(): array
{
    return [
        'error' => [
            'code' => 429,
            'status' => 'RESOURCE_EXHAUSTED',
            'details' => [[
                'violations' => [[
                    'quotaId' => 'GenerateRequestsPerDayPerProjectPerModel-FreeTier',
                ]],
            ]],
        ],
    ];
}

test('a key that runs out of quota is frozen for a day and the next key answers', function () {
    aiRotationOn();
    $first = aiRotationKey('google', 'first-key', 'gemini-2.5-flash', 0);
    $second = aiRotationKey('openrouter', 'second-key', 'google/gemini-2.5-flash', 1);

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(aiDailyQuotaBody(), 429),
        'openrouter.ai/*' => Http::response([
            'choices' => [['message' => ['content' => 'Second key answered.']]],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5],
        ]),
    ]);

    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.assist'), ['feature' => 'bio', 'instruction' => 'Write a bio'])
        ->assertOk()
        ->assertJsonPath('text', 'Second key answered.');

    $first->refresh();

    expect($first->frozen_until)->not->toBeNull()
        ->and($first->frozen_until->isFuture())->toBeTrue()
        ->and($first->frozen_reason)->toContain('quota')
        ->and($second->refresh()->frozen_until)->toBeNull();

    Http::assertSentCount(2);
});

test('a cooling key is skipped until its freeze expires', function () {
    aiRotationOn();
    $first = aiRotationKey('google', 'first-key');

    $first->forceFill([
        'frozen_until' => now()->addHours(20),
        'frozen_reason' => 'Out of quota.',
    ])->save();

    aiRotationKey('openrouter', 'second-key', null, 1);

    Http::fake([
        'openrouter.ai/*' => Http::response([
            'choices' => [['message' => ['content' => 'Still working.']]],
        ]),
    ]);

    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.assist'), ['feature' => 'bio', 'instruction' => 'Write'])
        ->assertOk();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'openrouter.ai'));
});

test('a per-minute rate limit is retried but does not freeze the key', function () {
    aiRotationOn();
    $first = aiRotationKey('google', 'first-key');

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'error' => [
                'code' => 429,
                'status' => 'RESOURCE_EXHAUSTED',
                'details' => [[
                    'violations' => [[
                        'quotaId' => 'GenerateRequestsPerMinutePerProjectPerModel-FreeTier',
                    ]],
                ]],
            ],
        ], 429),
        'openrouter.ai/*' => Http::response([
            'choices' => [['message' => ['content' => 'Fallback.']]],
        ]),
    ]);

    aiRotationKey('openrouter', 'second-key', null, 1);

    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.assist'), ['feature' => 'bio', 'instruction' => 'Write'])
        ->assertOk();

    expect($first->refresh()->frozen_until)->toBeNull();

    Http::assertSentCount(3);
});

test('a request is refused while every key is cooling down', function () {
    aiRotationOn();
    aiRotationKey('google', 'first-key');
    aiRotationKey('openrouter', 'second-key', null, 1);

    AiCredential::query()->update([
        'frozen_until' => now()->addHours(5),
        'frozen_reason' => 'Out of quota.',
    ]);

    Http::fake();

    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.assist'), ['feature' => 'bio', 'instruction' => 'Write'])
        ->assertStatus(429);

    Http::assertNothingSent();
});

test('quota exhaustion is separated from a transient rate limit', function () {
    expect((new AiRequestFailed('x', 429, '{"error":{"message":"Insufficient credits"}}'))->quotaExhausted())->toBeTrue()
        ->and((new AiRequestFailed('x', 402))->quotaExhausted())->toBeTrue()
        ->and((new AiRequestFailed('x', 429, 'GenerateRequestsPerMinutePerProjectPerModel-FreeTier'))->quotaExhausted())->toBeFalse()
        ->and((new AiRequestFailed('x', 500))->quotaExhausted())->toBeFalse()
        ->and((new AiRequestFailed('x', 429))->quotaExhausted())->toBeFalse();
});

test('admins can add, reorder, unfreeze and remove keys', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.ai-credentials.store'), [
            'provider' => 'google',
            'label' => 'Work',
            'model' => 'gemini-2.5-flash',
            'api_key' => 'google-secret',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $first = AiCredential::query()->firstOrFail();
    $stored = DB::table('ai_credentials')->where('id', $first->id)->value('api_key');

    expect($stored)->not->toBe('google-secret')
        ->and($first->api_key)->toBe('google-secret');

    $this->actingAs($admin)
        ->post(route('admin.ai-credentials.store'), [
            'provider' => 'openrouter',
            'api_key' => 'router-secret',
        ])
        ->assertRedirect();

    $second = AiCredential::query()->where('provider', 'openrouter')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('admin.ai-credentials.move', $second), ['direction' => 'up'])
        ->assertRedirect();

    expect($second->refresh()->position)->toBe(0)
        ->and($first->refresh()->position)->toBe(1);

    $first->forceFill([
        'frozen_until' => now()->addDay(),
        'frozen_reason' => 'Out of quota.',
    ])->save();

    $this->actingAs($admin)
        ->get(route('admin.settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('aiCredentials', 2)
            ->where('aiCredentials.1.is_frozen', true)
            ->missing('aiCredentials.1.api_key'));

    $this->actingAs($admin)
        ->post(route('admin.ai-credentials.unfreeze', $first))
        ->assertRedirect();

    expect($first->refresh()->frozen_until)->toBeNull();

    $this->actingAs($admin)
        ->delete(route('admin.ai-credentials.destroy', $second))
        ->assertRedirect();

    expect(AiCredential::query()->count())->toBe(1);
});

test('non admins cannot manage ai keys', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('admin.ai-credentials.store'), [
            'provider' => 'google',
            'api_key' => 'secret',
        ])
        ->assertForbidden();
});
