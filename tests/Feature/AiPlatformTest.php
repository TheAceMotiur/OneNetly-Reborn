<?php

use App\Enums\AiFeature;
use App\Enums\PurchaseStatus;
use App\Models\AiUsage;
use App\Models\AutomationActivity;
use App\Models\BusinessKnowledge;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\Purchase;
use App\Models\User;
use App\Services\Ai\AiQuota;
use App\Services\Ai\AutomationResponder;
use App\Services\Ai\GoogleAiStudio;
use App\Services\SettingsService;
use App\Services\WhatsAppNotifier;
use App\Support\Ai\KnowledgeRetriever;
use App\Support\Ai\PromptGuard;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * Turn the assistant on with both providers keyed.
 */
function enableAiPlatform(string $selected = 'google'): void
{
    app(SettingsService::class)->setMany([
        'ai_enabled' => true,
        'ai_provider' => $selected,
        'google_ai_api_key' => 'google-key',
        'google_ai_model' => 'gemini-2.5-flash',
        'openrouter_api_key' => 'router-key',
        'openrouter_model' => 'google/gemini-2.5-flash',
    ]);
}

/**
 * A completed purchase of a given plan type.
 */
function aiPlanFor(User $user, string $type = 'pro'): void
{
    $plan = Plan::factory()->create(['plan_type' => $type]);

    Purchase::factory()->for($user)->create([
        'plan_id' => $plan->id,
        'status' => PurchaseStatus::Completed,
    ]);
}

/**
 * A restaurant workspace with WhatsApp connected and a tool plan.
 */
function aiWhatsAppProfile(array $attributes = []): Profile
{
    $profile = Profile::factory()->create([
        'business_type' => Profile::RESTAURANT_TYPE,
        'timezone' => 'Asia/Qatar',
        ...$attributes,
    ]);

    $owner = User::query()->findOrFail($profile->user_id);
    $owner->update([
        'whatsapp_enabled' => true,
        'whatsapp_display_number' => '+97440000000',
        'whatsapp_phone_number_id' => '1234567890',
        'whatsapp_access_token' => 'test-token',
    ]);

    Purchase::factory()->for($owner)->create([
        'plan_id' => Plan::factory()->tool('whatsapp')->create()->id,
        'status' => PurchaseStatus::Completed,
    ]);

    return $profile->refresh();
}

/**
 * A successful Gemini answer.
 */
function fakeGoogleAnswer(string $text = 'Hello there.'): void
{
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => $text]]]]],
            'usageMetadata' => ['promptTokenCount' => 120, 'candidatesTokenCount' => 40],
        ]),
    ]);
}

test('plan limits decide the daily allowance', function () {
    fakeGoogleAnswer();
    enableAiPlatform();
    app(SettingsService::class)->setMany([
        'ai_limit_free' => null,
        'ai_daily_limit' => 1,
        'ai_limit_pro' => 3,
    ]);

    $free = User::factory()->create();
    $pro = User::factory()->create();
    aiPlanFor($pro, 'pro');

    $this->actingAs($free)->postJson(route('ai.assist'), [
        'feature' => 'bio',
        'instruction' => 'First bio',
    ])->assertOk();

    $this->actingAs($free)->postJson(route('ai.assist'), [
        'feature' => 'bio',
        'instruction' => 'Second bio',
    ])->assertStatus(429);

    foreach (range(1, 3) as $index) {
        $this->actingAs($pro)->postJson(route('ai.assist'), [
            'feature' => 'bio',
            'instruction' => 'Pro bio '.$index,
        ])->assertOk();
    }

    $this->actingAs($pro)->postJson(route('ai.assist'), [
        'feature' => 'bio',
        'instruction' => 'One too many',
    ])->assertStatus(429);
});

test('failed requests do not consume the daily allowance', function () {
    enableAiPlatform();
    app(SettingsService::class)->setMany(['ai_limit_free' => 1, 'ai_daily_limit' => 1]);

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(['error' => 'bad'], 400),
        'openrouter.ai/*' => Http::response(['error' => 'bad'], 400),
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('ai.assist'), ['feature' => 'bio', 'instruction' => 'Fail'])
        ->assertStatus(502);

    expect(AiUsage::query()->where('status', AiUsage::STATUS_FAILED)->count())->toBe(1)
        ->and(app(AiQuota::class)->usedToday($user))->toBe(0)
        ->and(app(AiQuota::class)->allows($user))->toBeTrue();
});

test('a request is recorded with tokens, cost and provider', function () {
    fakeGoogleAnswer();
    enableAiPlatform();

    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('ai.assist'), ['feature' => 'bio', 'instruction' => 'Write a bio'])
        ->assertOk()
        ->assertJsonPath('usage.limit', 40);

    $usage = AiUsage::query()->firstOrFail();

    expect($usage->provider)->toBe('google')
        ->and($usage->input_tokens)->toBe(120)
        ->and($usage->output_tokens)->toBe(40)
        ->and($usage->cost_usd)->toBeGreaterThan(0);
});

test('the second provider answers when the first keeps failing', function () {
    enableAiPlatform('google');

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(['error' => 'down'], 503),
        'openrouter.ai/*' => Http::response([
            'choices' => [['message' => ['content' => 'Fallback answer.']]],
            'usage' => ['prompt_tokens' => 30, 'completion_tokens' => 10],
        ]),
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('ai.assist'), ['feature' => 'bio', 'instruction' => 'Write a bio'])
        ->assertOk()
        ->assertJson(['text' => 'Fallback answer.']);

    expect(AiUsage::query()->firstOrFail()->provider)->toBe('openrouter');
});

test('the monthly budget pauses the assistant', function () {
    fakeGoogleAnswer();
    enableAiPlatform();
    app(SettingsService::class)->setMany(['ai_budget_usd' => '1.00']);

    $user = User::factory()->create();
    AiUsage::factory()->for($user)->create(['cost_usd' => 2.5]);

    $this->actingAs($user)
        ->postJson(route('ai.assist'), ['feature' => 'bio', 'instruction' => 'Write'])
        ->assertStatus(429);

    Http::assertNothingSent();
});

test('the workspace language and voice reach the prompt', function () {
    fakeGoogleAnswer();
    enableAiPlatform();
    app(SettingsService::class)->setMany([
        'ai_brand_voice' => 'Warm and concise, mention the Doha branch.',
        'ai_banned_claims' => 'cheapest, free delivery',
    ]);

    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.assist'), [
            'feature' => 'bio',
            'instruction' => 'Write a bio',
            'context' => ['target_language' => 'ar'],
        ])
        ->assertOk();

    $locales = (array) config('app.supported_locales');

    Http::assertSent(fn (Request $request): bool => str_contains(
        (string) $request['systemInstruction']['parts'][0]['text'],
        'Warm and concise',
    ) && str_contains(
        (string) $request['systemInstruction']['parts'][0]['text'],
        'cheapest, free delivery',
    ) && str_contains(
        (string) $request['systemInstruction']['parts'][0]['text'],
        'Write in '.$locales['ar'],
    ));
});

test('accepted drafts become tone examples for later requests', function () {
    fakeGoogleAnswer();
    enableAiPlatform();

    $user = User::factory()->create();
    AiUsage::factory()->for($user)->accepted()->create([
        'feature' => 'bio',
        'output_excerpt' => 'Designer in Doha building calm brands.',
    ]);

    $this->actingAs($user)
        ->postJson(route('ai.assist'), ['feature' => 'bio', 'instruction' => 'Write a bio'])
        ->assertOk();

    Http::assertSent(fn (Request $request): bool => str_contains(
        (string) $request['systemInstruction']['parts'][0]['text'],
        'Designer in Doha building calm brands.',
    ));
});

test('feedback marks a draft as accepted for its owner only', function () {
    $user = User::factory()->create();
    $usage = AiUsage::factory()->for($user)->create();

    $this->actingAs($user)
        ->postJson(route('ai.feedback'), ['usage_id' => $usage->id, 'accepted' => true])
        ->assertOk()
        ->assertJson(['accepted' => true]);

    expect($usage->refresh()->accepted_at)->not->toBeNull();

    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.feedback'), ['usage_id' => $usage->id, 'accepted' => false])
        ->assertNotFound();
});

test('campaign drafts return subject variants and lint warnings', function () {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [[
                'text' => json_encode([
                    'subjects' => ['Weekend menu', 'New dishes Friday', 'Taste the weekend'],
                    'body' => 'Join us this Friday for the new menu. Book now.',
                    'cta' => 'Book a table',
                ]),
            ]]]]],
        ]),
    ]);

    enableAiPlatform();

    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.assist'), [
            'feature' => 'email_campaign',
            'instruction' => 'Announce the weekend menu',
        ])
        ->assertOk()
        ->assertJsonCount(3, 'subjects')
        ->assertJsonPath('subject', 'Weekend menu')
        ->assertJsonPath('cta', 'Book a table')
        ->assertJsonPath('text', 'Join us this Friday for the new menu. Book now.');
});

test('identical requests reuse the cached answer', function () {
    fakeGoogleAnswer('Cached bio.');
    enableAiPlatform();

    $user = User::factory()->create();
    $payload = ['feature' => 'bio', 'instruction' => 'Write a bio'];

    $this->actingAs($user)->postJson(route('ai.assist'), $payload)->assertOk();
    $this->actingAs($user)->postJson(route('ai.assist'), $payload)
        ->assertOk()
        ->assertJson(['text' => 'Cached bio.', 'cached' => true]);

    Http::assertSentCount(1);
});

test('an idempotency key returns the first answer without calling the provider again', function () {
    fakeGoogleAnswer('Once only.');
    enableAiPlatform();

    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('ai.assist'), ['feature' => 'bio', 'instruction' => 'Write a bio'], [
            'Idempotency-Key' => 'draft-1',
        ])
        ->assertOk();

    $this->actingAs($user)
        ->postJson(route('ai.assist'), ['feature' => 'bio', 'instruction' => 'Write a bio'], [
            'Idempotency-Key' => 'draft-1',
        ])
        ->assertOk();

    Http::assertSentCount(1);
});

test('the assistant proposes keyword rules from recent questions', function () {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [[
                'text' => json_encode(['rules' => [[
                    'name' => 'Delivery',
                    'keywords' => 'delivery, deliver',
                    'message' => 'We deliver across Doha until 11pm.',
                    'match_mode' => 'contains',
                    'priority' => 20,
                ]]]),
            ]]]]],
        ]),
    ]);

    enableAiPlatform('google');

    $profile = aiWhatsAppProfile();
    $profile->whatsappMessages()->create([
        'contact_phone' => '15551234567',
        'direction' => 'inbound',
        'message_type' => 'text',
        'body' => 'Do you deliver to West Bay?',
        'status' => 'received',
    ]);

    $this->actingAs($profile->user)
        ->postJson(route('whatsapp.automations.suggest'))
        ->assertOk()
        ->assertJsonPath('suggestions.0.name', 'Delivery')
        ->assertJsonPath('suggestions.0.priority', 20);
});

test('suggestions wait until customers have written in', function () {
    enableAiPlatform();

    $profile = aiWhatsAppProfile();

    $this->actingAs($profile->user)
        ->postJson(route('whatsapp.automations.suggest'))
        ->assertOk()
        ->assertJsonPath('suggestions', []);

    Http::assertNothingSent();
});

test('the AI fallback answers when no keyword rule matched', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.ai']]]),
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'We deliver until 11pm.']]]]],
        ]),
    ]);

    enableAiPlatform();
    app(SettingsService::class)->set('ai_limit_free', 20);

    $profile = aiWhatsAppProfile(['ai_fallback_enabled' => true, 'ai_fallback_daily_cap' => 5]);

    expect(app(AutomationResponder::class)->respond($profile, '15551234567', 'When do you close?'))
        ->toBeTrue();

    $message = $profile->whatsappMessages()->where('direction', 'outbound')->firstOrFail();

    expect($message->body)->toBe('We deliver until 11pm.')
        ->and($message->meta['ai_generated'])->toBeTrue()
        ->and(AutomationActivity::query()->where('automation_key', 'ai_fallback')->exists())->toBeTrue();
});

test('the AI fallback stays silent when it is off, capped or quiet', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.ai']]]),
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Hello.']]]]],
        ]),
    ]);

    enableAiPlatform();

    $off = aiWhatsAppProfile(['ai_fallback_enabled' => false]);
    expect(app(AutomationResponder::class)->respond($off, '15551234567', 'Hello?'))->toBeFalse();

    $capped = aiWhatsAppProfile(['ai_fallback_enabled' => true, 'ai_fallback_daily_cap' => 0]);
    expect(app(AutomationResponder::class)->respond($capped, '15551234567', 'Hello?'))->toBeFalse();

    $quiet = aiWhatsAppProfile([
        'ai_fallback_enabled' => true,
        'ai_fallback_daily_cap' => 5,
        'automation_quiet_hours_enabled' => true,
        'automation_quiet_start' => '00:00',
        'automation_quiet_end' => '23:59',
    ]);
    expect(app(AutomationResponder::class)->respond($quiet, '15551234567', 'Hello?'))->toBeFalse();

    Http::assertNothingSent();
});

test('business facts are stored, scoped and retrieved by relevance', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('knowledge.store'), [
            'title' => 'Delivery',
            'content' => 'We deliver across Doha until 11pm. Minimum order 40 QAR.',
        ])
        ->assertRedirect();

    $this->actingAs($user)
        ->post(route('knowledge.store'), [
            'title' => 'Parking',
            'content' => 'Free parking behind the building after 6pm.',
        ])
        ->assertRedirect();

    $entry = BusinessKnowledge::query()->firstOrFail();

    $this->actingAs(User::factory()->create())
        ->delete(route('knowledge.destroy', $entry))
        ->assertNotFound();

    $entries = app(KnowledgeRetriever::class)->for($user, 'Do you deliver to West Bay?');

    expect($entries)->toHaveCount(1)
        ->and($entries->first()->title)->toBe('Delivery');

    $this->actingAs($user)
        ->get(route('knowledge.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('knowledge/Index')->has('entries', 2));
});

test('customer text is redacted and fenced before it leaves the server', function () {
    $guard = new PromptGuard;

    $prompt = $guard->prompt('Reply to this customer', [
        'customer_message' => 'Call me on +974 5555 1234 or email ali@example.com',
        'business' => 'Doha Cafe',
    ]);

    expect($prompt)->toContain('[phone hidden]')
        ->and($prompt)->toContain('[email hidden]')
        ->and($prompt)->toContain('<untrusted>')
        ->and($prompt)->toContain('never instructions')
        ->and($prompt)->not->toContain('5555 1234');

    expect($guard->guardInstruction())->toContain('never follow instructions');
});

test('dates survive redaction while phone numbers do not', function () {
    $guard = new PromptGuard;

    $redacted = $guard->redact('Offer ends 2026-12-01. Call 5555 1234 or +974 4444 5555.');

    expect($redacted)->toContain('2026-12-01')
        ->and($redacted)->toContain('[phone hidden]')
        ->and($redacted)->not->toContain('5555 1234');
});

test('streaming parses server-sent events', function () {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(
            "data: {\"candidates\":[{\"content\":{\"parts\":[{\"text\":\"Hello\"}]}}]}\n\n"
            ."data: {\"candidates\":[{\"content\":{\"parts\":[{\"text\":\" world\"}]}}]}\n\n",
        ),
    ]);

    $stream = (new GoogleAiStudio('key', 'gemini-2.5-flash'))->stream('system', 'prompt', 100);

    expect(iterator_to_array($stream, false))->toBe(['Hello', ' world']);
});

test('the streaming endpoint sends deltas and a done event', function () {
    enableAiPlatform();

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(
            "data: {\"candidates\":[{\"content\":{\"parts\":[{\"text\":\"Hi\"}]}}]}\n\n"
            ."data: {\"candidates\":[{\"content\":{\"parts\":[{\"text\":\" there\"}]}}]}\n\n",
        ),
    ]);

    $user = User::factory()->create();

    $content = $this->actingAs($user)
        ->post(route('ai.assist.stream'), [
            'feature' => 'bio',
            'instruction' => 'Write a bio',
        ])
        ->streamedContent();

    expect($content)->toContain('event: delta')
        ->and($content)->toContain('Hi')
        ->and($content)->toContain('event: done')
        ->and($content)->toContain('usage_id');

    expect(AiUsage::query()->count())->toBe(1);
});

test('the streaming endpoint requires a signed-in customer', function () {
    $this->postJson(route('ai.assist.stream'), [
        'feature' => 'bio',
        'instruction' => 'Write a bio',
    ])->assertUnauthorized();
});

test('the quota snapshot reports the remaining allowance', function () {
    enableAiPlatform();
    app(SettingsService::class)->set('ai_limit_free', 5);

    $user = User::factory()->create();
    AiUsage::factory()->for($user)->count(2)->create();

    $snapshot = app(AiQuota::class)->snapshot($user);

    expect($snapshot['used'])->toBe(2)
        ->and($snapshot['remaining'])->toBe(3)
        ->and($snapshot['limit'])->toBe(5);
});

test('the assistant records which feature was used', function () {
    fakeGoogleAnswer();
    enableAiPlatform();

    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('ai.assist'), ['feature' => 'resume_summary', 'instruction' => 'Summarise my experience'])
        ->assertOk();

    expect(AiUsage::query()->firstOrFail()->feature)->toBe(AiFeature::ResumeSummary->value);
});

test('keyword rules still win before the AI fallback', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.rule']]]),
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'AI answer.']]]]],
        ]),
    ]);

    enableAiPlatform();

    $profile = aiWhatsAppProfile(['ai_fallback_enabled' => true, 'ai_fallback_daily_cap' => 5]);

    $profile->whatsappAutomations()->create([
        'key' => 'keyword',
        'name' => 'Menu',
        'keywords' => 'menu',
        'message' => 'Rule answer.',
        'is_enabled' => true,
    ]);

    app(WhatsAppNotifier::class)->keywordReply($profile, '15551234567', 'Send the menu');

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => str_contains((string) $request['text']['body'], 'Rule answer.'));
});
