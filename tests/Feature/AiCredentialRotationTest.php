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
 * Turn the assistant on without any keys.
 */
function aiRotationOn(): void
{
    app(SettingsService::class)->setMany([
        'ai_enabled' => true,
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

test('a model that runs out of quota rests and the next key answers', function () {
    aiRotationOn();
    $first = aiKey('first-key', ['gemini-2.5-flash'], 0);
    $second = aiKey('second-key', ['gemini-2.0-flash'], 1);

    Http::fake(fn (Request $request) => $request->hasHeader('x-goog-api-key', 'first-key')
        ? Http::response(aiDailyQuotaBody(), 429)
        : Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Second key answered.']]]]],
            'usageMetadata' => ['promptTokenCount' => 10, 'candidatesTokenCount' => 5],
        ]));

    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.assist'), ['feature' => 'bio', 'instruction' => 'Write a bio'])
        ->assertOk()
        ->assertJsonPath('text', 'Second key answered.');

    $first->refresh();

    expect($first->frozen_until)->not->toBeNull()
        ->and($first->frozen_until->isFuture())->toBeTrue()
        ->and($first->frozen_reason)->toContain('quota')
        ->and($first->isModelCooling('gemini-2.5-flash'))->toBeTrue()
        ->and($second->refresh()->frozen_until)->toBeNull();

    Http::assertSentCount(2);
});

test('another model on the same key answers before the next key', function () {
    aiRotationOn();
    $first = aiKey('first-key', ['gemini-2.5-flash', 'gemini-2.5-pro'], 0);
    aiKey('second-key', ['gemini-2.0-flash'], 1);

    Http::fake(fn (Request $request) => str_contains($request->url(), 'models/gemini-2.5-flash')
        ? Http::response(aiDailyQuotaBody(), 429)
        : Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'The other model answered.']]]]],
        ]));

    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.assist'), ['feature' => 'bio', 'instruction' => 'Write a bio'])
        ->assertOk()
        ->assertJsonPath('text', 'The other model answered.');

    expect($first->refresh()->frozen_until)->toBeNull()
        ->and($first->isModelCooling('gemini-2.5-flash'))->toBeTrue()
        ->and($first->isModelCooling('gemini-2.5-pro'))->toBeFalse();

    Http::assertNotSent(fn (Request $request): bool => $request->hasHeader('x-goog-api-key', 'second-key'));
});

test('a cooling key is skipped until its freeze expires', function () {
    aiRotationOn();
    $first = aiKey('first-key');

    $first->forceFill([
        'frozen_until' => now()->addHours(20),
        'frozen_reason' => 'Out of quota.',
    ])->save();

    aiKey('second-key', ['gemini-2.0-flash'], 1);

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Still working.']]]]],
        ]),
    ]);

    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.assist'), ['feature' => 'bio', 'instruction' => 'Write'])
        ->assertOk();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->hasHeader('x-goog-api-key', 'second-key'));
});

test('a per-minute rate limit is retried but does not rest the model', function () {
    aiRotationOn();
    $first = aiKey('first-key', ['gemini-2.5-flash'], 0);
    aiKey('second-key', ['gemini-2.0-flash'], 1);

    Http::fake(fn (Request $request) => $request->hasHeader('x-goog-api-key', 'first-key')
        ? Http::response([
            'error' => [
                'code' => 429,
                'status' => 'RESOURCE_EXHAUSTED',
                'details' => [[
                    'violations' => [[
                        'quotaId' => 'GenerateRequestsPerMinutePerProjectPerModel-FreeTier',
                    ]],
                ]],
            ],
        ], 429)
        : Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Fallback.']]]]],
        ]));

    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.assist'), ['feature' => 'bio', 'instruction' => 'Write'])
        ->assertOk();

    $first->refresh();

    expect($first->frozen_until)->toBeNull()
        ->and($first->isModelCooling('gemini-2.5-flash'))->toBeFalse();

    Http::assertSentCount(3);
});

test('a request is refused while every key is cooling down', function () {
    aiRotationOn();
    aiKey('first-key', ['gemini-2.5-flash'], 0);
    aiKey('second-key', ['gemini-2.0-flash'], 1);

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

test('admins fetch the models one key can use', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'models' => [
                ['name' => 'models/gemini-2.5-flash', 'displayName' => 'Gemini 2.5 Flash', 'supportedGenerationMethods' => ['generateContent', 'countTokens']],
                ['name' => 'models/text-embedding-004', 'displayName' => 'Embedding', 'supportedGenerationMethods' => ['embedContent']],
                ['name' => 'models/gemini-2.5-pro', 'displayName' => 'Gemini 2.5 Pro', 'supportedGenerationMethods' => ['generateContent']],
            ],
        ]),
    ]);

    $this->actingAs($admin)
        ->postJson(route('admin.ai-credentials.models'), ['api_key' => 'fresh-key'])
        ->assertOk()
        ->assertJsonCount(2, 'models')
        ->assertJsonPath('models.0.id', 'gemini-2.5-flash')
        ->assertJsonPath('models.0.label', 'Gemini 2.5 Flash')
        ->assertJsonPath('models.1.id', 'gemini-2.5-pro');

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/v1beta/models')
        && $request->hasHeader('x-goog-api-key', 'fresh-key'));
});

test('a key google rejects shows a readable error', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(['error' => ['code' => 400]], 400),
    ]);

    $this->actingAs($admin)
        ->postJson(route('admin.ai-credentials.models'), ['api_key' => 'bad-key'])
        ->assertStatus(422)
        ->assertJsonStructure(['message']);
});

test('a key needs at least one selected model', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.ai-credentials.store'), ['api_key' => 'google-secret'])
        ->assertSessionHasErrors('models');

    expect(AiCredential::query()->count())->toBe(0);
});

test('admins can add, reorder, unfreeze and remove keys', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.ai-credentials.store'), [
            'label' => 'Work',
            'models' => ['gemini-2.5-flash', 'gemini-2.5-pro'],
            'api_key' => 'google-secret',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $first = AiCredential::query()->firstOrFail();
    $stored = DB::table('ai_credentials')->where('id', $first->id)->value('api_key');

    expect($stored)->not->toBe('google-secret')
        ->and($first->api_key)->toBe('google-secret')
        ->and($first->model)->toBe('gemini-2.5-flash')
        ->and($first->modelList())->toBe(['gemini-2.5-flash', 'gemini-2.5-pro']);

    $this->actingAs($admin)
        ->post(route('admin.ai-credentials.store'), [
            'models' => ['gemini-2.0-flash'],
            'api_key' => 'second-secret',
        ])
        ->assertRedirect();

    $second = AiCredential::query()->orderByDesc('id')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('admin.ai-credentials.move', $second), ['direction' => 'up'])
        ->assertRedirect();

    expect($second->refresh()->position)->toBe(0)
        ->and($first->refresh()->position)->toBe(1);

    $first->forceFill([
        'frozen_until' => now()->addDay(),
        'frozen_reason' => 'Out of quota.',
    ])->save();
    $first->coolModel('gemini-2.5-flash');

    $this->actingAs($admin)
        ->get(route('admin.settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('aiCredentials', 2)
            ->where('aiCredentials.1.is_frozen', true)
            ->where('aiCredentials.0.models', ['gemini-2.0-flash'])
            ->missing('aiCredentials.1.api_key'));

    $this->actingAs($admin)
        ->post(route('admin.ai-credentials.unfreeze', $first))
        ->assertRedirect();

    expect($first->refresh()->frozen_until)->toBeNull()
        ->and($first->isModelCooling('gemini-2.5-flash'))->toBeFalse();

    $this->actingAs($admin)
        ->delete(route('admin.ai-credentials.destroy', $second))
        ->assertRedirect();

    expect(AiCredential::query()->count())->toBe(1);
});

test('non admins cannot manage ai keys', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('admin.ai-credentials.store'), [
            'api_key' => 'secret',
            'models' => ['gemini-2.5-flash'],
        ])
        ->assertForbidden();
});
