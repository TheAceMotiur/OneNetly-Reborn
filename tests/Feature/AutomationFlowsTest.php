<?php

use App\Enums\PurchaseStatus;
use App\Models\AutomationActivity;
use App\Models\AutomationFlow;
use App\Models\AutomationFlowSession;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\Purchase;
use App\Models\User;
use App\Services\Automations\FlowRunner;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Http;

/**
 * @param  array<string, mixed>  $attributes
 */
function flowProfile(array $attributes = []): Profile
{
    $profile = Profile::factory()->create([
        'business_type' => Profile::RESTAURANT_TYPE,
        'is_published' => true,
        ...$attributes,
    ]);

    User::query()->findOrFail($profile->user_id)->update([
        'facebook_enabled' => true,
        'facebook_page_name' => 'OneNetly Kitchen',
        'facebook_page_id' => '1234567890',
        'facebook_page_access_token' => 'page-token',
    ]);

    Purchase::factory()
        ->for(User::query()->findOrFail($profile->user_id))
        ->create([
            'plan_id' => Plan::factory()->tool('facebook')->create()->id,
            'status' => PurchaseStatus::Completed,
        ]);

    return $profile;
}

/**
 * @return array<int, array{message: string, options: array<int, array{label: string, next: int}>}>
 */
function flowSteps(): array
{
    return [
        [
            'message' => 'Hi {customer}, what do you need?',
            'options' => [
                ['label' => 'Menu', 'next' => 1],
                ['label' => 'Book', 'next' => 2],
            ],
        ],
        ['message' => 'Here is our menu.', 'options' => []],
        ['message' => 'How many guests?', 'options' => []],
    ];
}

test('owners can create, update and delete a facebook flow', function () {
    $owner = User::factory()->withAllTools()->create();
    $profile = flowProfile(['user_id' => $owner->id]);

    $this->actingAs($owner)
        ->post(route('facebook.automations.flows.store', ['restaurant' => $profile->username]), [
            'name' => 'Menu questions',
            'trigger' => 'keyword',
            'keywords' => 'menu, food',
            'is_active' => true,
            'steps' => flowSteps(),
        ])
        ->assertRedirect();

    $flow = $profile->automationFlows()->first();

    expect($flow?->platform)->toBe('facebook')
        ->and($flow?->steps)->toHaveCount(3)
        ->and($flow?->steps[0]['options'][0]['label'])->toBe('Menu');

    $this->actingAs($owner)
        ->patch(route('facebook.automations.flows.update', [
            'restaurant' => $profile->username,
            'flow' => $flow?->id,
        ]), [
            'name' => 'Menu questions',
            'trigger' => 'keyword',
            'keywords' => 'menu',
            'is_active' => false,
            'steps' => flowSteps(),
        ])
        ->assertRedirect();

    expect($flow?->refresh()->is_active)->toBeFalse();

    $this->actingAs($owner)
        ->delete(route('facebook.automations.flows.destroy', [
            'restaurant' => $profile->username,
            'flow' => $flow?->id,
        ]))
        ->assertRedirect();

    expect(AutomationFlow::query()->whereKey($flow?->id)->exists())->toBeFalse();
});

test('an option cannot jump backwards or past the last step', function () {
    $owner = User::factory()->withAllTools()->create();
    $profile = flowProfile(['user_id' => $owner->id]);

    $steps = flowSteps();
    $steps[1]['options'] = [['label' => 'Back to start', 'next' => 0]];

    $this->actingAs($owner)
        ->post(route('facebook.automations.flows.store', ['restaurant' => $profile->username]), [
            'name' => 'Broken flow',
            'trigger' => 'keyword',
            'keywords' => 'menu',
            'steps' => $steps,
        ])
        ->assertSessionHasErrors('steps.1.options');

    expect($profile->automationFlows()->count())->toBe(0);
});

test('a flow cannot be edited from another page', function () {
    $owner = User::factory()->withAllTools()->create();
    $profile = flowProfile(['user_id' => $owner->id]);

    $other = flowProfile();
    $flow = $other->automationFlows()->create([
        'platform' => 'facebook',
        'name' => 'Somebody else',
        'trigger' => 'keyword',
        'keywords' => 'hi',
        'steps' => flowSteps(),
        'is_active' => true,
    ]);

    $this->actingAs($owner)
        ->delete(route('facebook.automations.flows.destroy', [
            'restaurant' => $profile->username,
            'flow' => $flow->id,
        ]))
        ->assertNotFound();

    expect($flow->fresh())->not->toBeNull();
});

test('a keyword flow answers a messenger message and remembers the conversation', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::sequence()
            ->push(['message_id' => 'm_flow_1'])
            ->push(['message_id' => 'm_flow_2']),
    ]);

    app(SettingsService::class)->set('facebook_app_secret', 'fb-secret');

    $profile = flowProfile();

    $profile->automationFlows()->create([
        'platform' => 'facebook',
        'name' => 'Menu questions',
        'trigger' => 'keyword',
        'keywords' => 'menu',
        'steps' => flowSteps(),
        'is_active' => true,
    ]);

    expect(app(FlowRunner::class)->start($profile, 'facebook', 'psid-flow', 'Can I see the menu?'))->toBeTrue();

    $session = AutomationFlowSession::query()->where('contact', 'psid-flow')->first();

    expect($session?->step_index)->toBe(0)
        ->and($session?->expires_at)->not->toBeNull();

    expect(app(FlowRunner::class)->advance($profile, 'facebook', 'psid-flow', 'Menu'))->toBeTrue()
        ->and(AutomationFlowSession::query()->where('contact', 'psid-flow')->exists())->toBeFalse()
        ->and(AutomationActivity::query()->where('automation_key', 'flow')->count())->toBe(2);

    Http::assertSent(fn ($request) => str_contains((string) $request['message']['text'], 'what do you need'));
    Http::assertSent(fn ($request) => $request['message']['text'] === 'Here is our menu.');
});

test('an unrelated answer ends the flow so keyword rules can reply', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['message_id' => 'm_flow_3']),
    ]);

    $profile = flowProfile();

    $profile->automationFlows()->create([
        'platform' => 'facebook',
        'name' => 'Menu questions',
        'trigger' => 'keyword',
        'keywords' => 'menu',
        'steps' => flowSteps(),
        'is_active' => true,
    ]);

    app(FlowRunner::class)->start($profile, 'facebook', 'psid-flow-2', 'menu please');

    expect(app(FlowRunner::class)->advance($profile, 'facebook', 'psid-flow-2', 'something else'))->toBeFalse()
        ->and(AutomationFlowSession::query()->where('contact', 'psid-flow-2')->exists())->toBeFalse();
});

test('the last step of a flow ends the conversation', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['message_id' => 'm_flow_4']),
    ]);

    $profile = flowProfile();

    $profile->automationFlows()->create([
        'platform' => 'facebook',
        'name' => 'One step',
        'trigger' => 'dm',
        'keywords' => null,
        'steps' => [['message' => 'Thanks for writing in, {customer}.', 'options' => []]],
        'is_active' => true,
    ]);

    expect(app(FlowRunner::class)->start($profile, 'facebook', 'psid-flow-3', 'hello'))->toBeTrue()
        ->and(AutomationFlowSession::query()->where('contact', 'psid-flow-3')->exists())->toBeFalse();
});

test('a signed messenger webhook starts the flow before the keyword rules', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['message_id' => 'm_flow_hook']),
    ]);

    app(SettingsService::class)->set('facebook_app_secret', 'fb-secret');

    $profile = flowProfile();

    $profile->facebookAutomations()->create([
        'key' => 'keyword',
        'name' => 'Old rule',
        'keywords' => 'menu',
        'message' => 'Old keyword reply',
        'is_enabled' => true,
    ]);

    $profile->automationFlows()->create([
        'platform' => 'facebook',
        'name' => 'Menu flow',
        'trigger' => 'keyword',
        'keywords' => 'menu',
        'steps' => flowSteps(),
        'is_active' => true,
    ]);

    $payload = [
        'object' => 'page',
        'entry' => [[
            'id' => '1234567890',
            'messaging' => [[
                'sender' => ['id' => 'psid-hook'],
                'recipient' => ['id' => '1234567890'],
                'message' => ['mid' => 'mid.flow', 'text' => 'send me the menu'],
            ]],
        ]],
    ];

    $this->call('POST', '/webhooks/facebook', [], [], [], [
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', (string) json_encode($payload), 'fb-secret'),
        'CONTENT_TYPE' => 'application/json',
    ], json_encode($payload))->assertOk();

    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => str_contains((string) $request['message']['text'], 'what do you need'));

    expect(AutomationFlowSession::query()->where('contact', 'psid-hook')->exists())->toBeTrue();
});

test('a comment flow replies to the comment instead of the thread', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['id' => 'comment_flow_reply']),
    ]);

    $profile = flowProfile();

    $profile->automationFlows()->create([
        'platform' => 'facebook',
        'name' => 'Comment menu',
        'trigger' => 'comment',
        'keywords' => 'menu',
        'steps' => [['message' => 'Thanks {customer}, the menu is on our page.', 'options' => []]],
        'is_active' => true,
    ]);

    expect(app(FlowRunner::class)->start(
        $profile,
        'facebook',
        'psid-commenter',
        'Where is the menu?',
        'Ada',
        ['comment'],
        'comment_1',
        true,
    ))->toBeTrue();

    Http::assertSent(fn ($request) => str_contains($request->url(), '/comment_1/comments')
        && $request['message'] === 'Thanks Ada, the menu is on our page.');
});

test('a twitter mention flow replies with the first step only', function () {
    Http::fake([
        'api.x.com/*' => Http::response(['data' => ['id' => 'tweet_reply_1']]),
    ]);

    $profile = flowProfile();

    User::query()->findOrFail($profile->user_id)->update([
        'twitter_enabled' => true,
        'twitter_user_id' => '42',
        'twitter_username' => 'onenetly',
        'twitter_access_token' => 'token',
    ]);

    $profile->automationFlows()->create([
        'platform' => 'twitter',
        'name' => 'Pricing mention',
        'trigger' => 'mention',
        'keywords' => 'price',
        'steps' => [
            [
                'message' => 'Thanks @{username}, our prices are on the site.',
                'options' => [['label' => 'Send me the link', 'next' => 1]],
            ],
            ['message' => 'Here is the link.', 'options' => []],
        ],
        'is_active' => true,
    ]);

    expect(app(FlowRunner::class)->start(
        $profile,
        'twitter',
        'ada',
        'what is the price?',
        'ada',
        ['keyword', 'mention'],
        'tweet_1',
    ))->toBeTrue();

    expect($profile->twitterPosts()->where('external_id', 'tweet_reply_1')->exists())->toBeTrue()
        ->and(AutomationFlowSession::query()->where('platform', 'twitter')->exists())->toBeFalse();
});
