<?php

use App\Enums\PurchaseStatus;
use App\Models\AutomationFlow;
use App\Models\AutomationPause;
use App\Models\ContactOptOut;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\Purchase;
use App\Models\User;
use App\Services\Automations\FlowRunner;
use App\Services\Automations\OptOutHandler;
use App\Support\Automations\FlowAnalytics;
use Illuminate\Support\Facades\Http;

/**
 * @param  array<string, mixed>  $attributes
 */
function takeoverProfile(array $attributes = []): Profile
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
function takeoverSteps(): array
{
    return [
        [
            'message' => 'Hi {customer}, what do you need?',
            'options' => [['label' => 'Menu', 'next' => 1]],
        ],
        ['message' => 'Here is our menu.', 'options' => []],
    ];
}

function takeoverFlow(Profile $profile, array $attributes = []): AutomationFlow
{
    return $profile->automationFlows()->create([
        'platform' => 'facebook',
        'name' => 'Menu flow',
        'trigger' => 'keyword',
        'keywords' => 'menu',
        'steps' => takeoverSteps(),
        'is_active' => true,
        ...$attributes,
    ]);
}

test('a stop reply blocks every later automation and confirms once', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['message_id' => 'm_stop']),
    ]);

    $profile = takeoverProfile();
    takeoverFlow($profile);

    expect(app(OptOutHandler::class)->handle($profile, 'facebook', 'psid-stop', 'STOP'))->toBeTrue()
        ->and(ContactOptOut::blocks($profile, 'facebook', 'psid-stop'))->toBeTrue();

    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => str_contains((string) $request['message']['text'], 'removed from automated messages'));

    expect(app(FlowRunner::class)->start($profile, 'facebook', 'psid-stop', 'menu'))->toBeFalse();

    Http::assertSentCount(1);
});

test('an opted out contact stays silent until they ask to start again', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['message_id' => 'm_opt']),
    ]);

    $profile = takeoverProfile();
    takeoverFlow($profile);

    app(OptOutHandler::class)->handle($profile, 'facebook', 'psid-again', 'unsubscribe');

    // Any other message while opted out is consumed without a reply.
    expect(app(OptOutHandler::class)->handle($profile, 'facebook', 'psid-again', 'hello there'))->toBeTrue();

    expect(app(OptOutHandler::class)->handle($profile, 'facebook', 'psid-again', 'start'))->toBeFalse()
        ->and(ContactOptOut::blocks($profile, 'facebook', 'psid-again'))->toBeFalse()
        ->and(app(FlowRunner::class)->start($profile, 'facebook', 'psid-again', 'menu'))->toBeTrue();
});

test('pausing a channel stops flows until it is resumed', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['message_id' => 'm_pause']),
    ]);

    $owner = User::factory()->withAllTools()->create();
    $profile = takeoverProfile(['user_id' => $owner->id]);
    takeoverFlow($profile);

    $this->actingAs($owner)
        ->put(route('facebook.automations.pause.update', ['restaurant' => $profile->username]), ['paused' => true])
        ->assertRedirect();

    expect($profile->refresh()->automationsPaused('facebook'))->toBeTrue()
        ->and(app(FlowRunner::class)->start($profile, 'facebook', 'psid-chan', 'menu'))->toBeFalse();

    Http::assertNothingSent();

    $this->actingAs($owner)
        ->put(route('facebook.automations.pause.update', ['restaurant' => $profile->username]), ['paused' => false])
        ->assertRedirect();

    expect(app(FlowRunner::class)->start($profile->refresh(), 'facebook', 'psid-chan', 'menu'))->toBeTrue();
});

test('replying from the inbox hands the conversation to the agent', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['message_id' => 'm_agent']),
    ]);

    $owner = User::factory()->withAllTools()->create();
    $profile = takeoverProfile(['user_id' => $owner->id]);
    takeoverFlow($profile);

    $this->actingAs($owner)
        ->post(route('facebook.inbox.send', ['restaurant' => $profile->username]), [
            'psid' => 'psid-human',
            'body' => 'A person is here.',
        ])
        ->assertRedirect();

    expect(AutomationPause::blocks($profile, 'facebook', 'psid-human'))->toBeTrue()
        ->and(app(FlowRunner::class)->start($profile, 'facebook', 'psid-human', 'menu'))->toBeFalse();

    $this->actingAs($owner)
        ->post(route('facebook.automations.pause.resume', ['restaurant' => $profile->username]), [
            'contact' => 'psid-human',
        ])
        ->assertRedirect();

    expect(AutomationPause::blocks($profile, 'facebook', 'psid-human'))->toBeFalse()
        ->and(app(FlowRunner::class)->start($profile, 'facebook', 'psid-human', 'menu'))->toBeTrue();
});

test('flow analytics count starts, completions and option picks', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::sequence()
            ->push(['message_id' => 'm_a1'])
            ->push(['message_id' => 'm_a2'])
            ->push(['message_id' => 'm_a3']),
    ]);

    $profile = takeoverProfile();
    $flow = takeoverFlow($profile);
    $runner = app(FlowRunner::class);

    $runner->start($profile, 'facebook', 'psid-a', 'menu');
    $runner->advance($profile, 'facebook', 'psid-a', 'Menu');
    $runner->start($profile, 'facebook', 'psid-b', 'menu');

    $stats = app(FlowAnalytics::class)->forFlows(collect([$flow]));

    expect($stats[$flow->id]['starts'])->toBe(2)
        ->and($stats[$flow->id]['completed'])->toBe(1)
        ->and($stats[$flow->id]['completion_rate'])->toBe(50)
        ->and($stats[$flow->id]['failed'])->toBe(0)
        ->and($stats[$flow->id]['options'][0]['label'])->toBe('Menu')
        ->and($stats[$flow->id]['options'][0]['picks'])->toBe(1);
});

test('the simulator walks a flow without sending anything', function () {
    Http::fake();

    $owner = User::factory()->withAllTools()->create();
    $profile = takeoverProfile(['user_id' => $owner->id]);
    $flow = takeoverFlow($profile);

    $response = $this->actingAs($owner)
        ->postJson(route('facebook.automations.flows.simulate', [
            'restaurant' => $profile->username,
            'flow' => $flow->id,
        ]), [
            'message' => 'menu',
            'answers' => ['Menu'],
        ]);

    $response->assertOk()
        ->assertJsonPath('trigger_matches', true)
        ->assertJsonCount(2, 'transcript')
        ->assertJsonPath('transcript.0.message', 'Hi there, what do you need?')
        ->assertJsonPath('transcript.1.message', 'Here is our menu.')
        ->assertJsonPath('warnings', []);

    Http::assertNothingSent();
});

test('the simulator reports steps that can never be reached', function () {
    $profile = takeoverProfile();

    $flow = takeoverFlow($profile, [
        'steps' => [
            ['message' => 'Hi', 'options' => []],
            ['message' => 'Orphan step', 'options' => []],
        ],
    ]);

    $warnings = app(FlowRunner::class)->warnings($flow);

    expect(implode(' ', $warnings))->toContain('never reached');
});

test('a flow from another page cannot be simulated', function () {
    $owner = User::factory()->withAllTools()->create();
    $profile = takeoverProfile(['user_id' => $owner->id]);

    $other = takeoverProfile();
    $flow = takeoverFlow($other);

    $this->actingAs($owner)
        ->postJson(route('facebook.automations.flows.simulate', [
            'restaurant' => $profile->username,
            'flow' => $flow->id,
        ]), ['message' => 'menu'])
        ->assertNotFound();
});
