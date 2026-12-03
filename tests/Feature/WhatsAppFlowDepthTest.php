<?php

use App\Enums\PurchaseStatus;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\Purchase;
use App\Models\User;
use App\Models\WhatsAppConversation;
use App\Models\WhatsAppFlow;
use App\Models\WhatsAppFlowEvent;
use App\Models\WhatsAppFlowSession;
use App\Services\SettingsService;
use App\Services\WhatsAppFlowRunner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * A page with WhatsApp connected and a tool plan.
 *
 * @param  array<string, mixed>  $attributes
 */
function flowDepthProfile(array $attributes = []): Profile
{
    $profile = Profile::factory()->create([
        'business_type' => Profile::RESTAURANT_TYPE,
        'is_published' => true,
        ...$attributes,
    ]);

    $owner = User::query()->findOrFail($profile->user_id);

    $owner->update([
        'whatsapp_enabled' => true,
        'whatsapp_display_number' => '+15550001111',
        'whatsapp_phone_number_id' => '1234567890',
        'whatsapp_access_token' => 'test-token',
    ]);

    Purchase::factory()
        ->for($owner)
        ->create([
            'plan_id' => Plan::factory()->tool('whatsapp')->create()->id,
            'status' => PurchaseStatus::Completed,
        ]);

    return $profile;
}

/**
 * A signed Meta webhook payload carrying one text message.
 *
 * @return array<string, mixed>
 */
function flowDepthWebhookPayload(string $body): array
{
    return [
        'entry' => [[
            'changes' => [[
                'value' => [
                    'metadata' => ['phone_number_id' => '1234567890'],
                    'contacts' => [['profile' => ['name' => 'Ada']]],
                    'messages' => [[
                        'from' => '15551234567',
                        'id' => 'wamid.inbound-'.md5($body),
                        'type' => 'text',
                        'text' => ['body' => $body],
                    ]],
                ],
            ]],
        ]],
    ];
}

test('an assign node stores a value the next message can use', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.assign']]]),
    ]);

    $profile = flowDepthProfile();

    $flow = WhatsAppFlow::factory()->for($profile)->create([
        'trigger_keyword' => 'plan',
        'steps' => [
            ['id' => 'hi', 'type' => WhatsAppFlow::STEP_MESSAGE, 'body' => 'Hi {name}.'],
            ['id' => 'set', 'type' => WhatsAppFlow::STEP_ASSIGN, 'variable' => 'plan', 'value' => 'gold'],
            ['id' => 'tell', 'type' => WhatsAppFlow::STEP_MESSAGE, 'body' => 'Your plan is {plan}.'],
        ],
    ]);

    app(WhatsAppFlowRunner::class)->enroll($profile, '15551234567', 'Ada', $flow, 'plan please');
    $this->artisan('whatsapp:run-flows')->assertSuccessful();

    $session = $flow->sessions()->firstOrFail();

    expect($session->status)->toBe(WhatsAppFlowSession::STATUS_COMPLETED)
        ->and(data_get($session->context, 'vars.plan'))->toBe('gold')
        ->and(WhatsAppFlowEvent::query()->where('whatsapp_flow_session_id', $session->id)->count())->toBe(3);

    Http::assertSent(fn ($request): bool => $request['text']['body'] === 'Your plan is gold.');

    $assign = WhatsAppFlowEvent::query()->where('node_type', WhatsAppFlow::STEP_ASSIGN)->firstOrFail();

    expect($assign->node_id)->toBe('set')
        ->and($assign->status)->toBe(WhatsAppFlowEvent::STATUS_OK)
        ->and($assign->payload['value'])->toBe('gold');
});

test('a form node waits and the reply resumes the flow', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.form']]]),
    ]);

    app(SettingsService::class)->set('whatsapp_app_secret', 'app-secret');

    $profile = flowDepthProfile();

    $flow = WhatsAppFlow::factory()->for($profile)->create([
        'trigger_keyword' => 'book',
        'steps' => [
            [
                'id' => 'ask',
                'type' => WhatsAppFlow::STEP_FORM,
                'body' => 'Which day works for you?',
                'variable' => 'day',
            ],
            ['id' => 'confirm', 'type' => WhatsAppFlow::STEP_MESSAGE, 'body' => 'Noted for {day}.'],
        ],
    ]);

    app(WhatsAppFlowRunner::class)->enroll($profile, '15551234567', 'Ada', $flow, 'book a table');
    $this->artisan('whatsapp:run-flows')->assertSuccessful();

    $session = $flow->sessions()->firstOrFail();

    expect($session->status)->toBe(WhatsAppFlowSession::STATUS_WAITING)
        ->and(WhatsAppFlowEvent::query()->where('status', WhatsAppFlowEvent::STATUS_WAITING)->exists())->toBeTrue();

    $payload = (string) json_encode(flowDepthWebhookPayload('Friday at eight'));

    $this->call('POST', '/webhooks/whatsapp', [], [], [], [
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $payload, 'app-secret'),
        'CONTENT_TYPE' => 'application/json',
    ], $payload)->assertOk();

    $session->refresh();

    expect($session->status)->toBe(WhatsAppFlowSession::STATUS_COMPLETED)
        ->and(data_get($session->context, 'vars.day'))->toBe('Friday at eight');

    Http::assertSent(fn ($request): bool => $request['text']['body'] === 'Noted for Friday at eight.');
});

test('a webhook node posts the run and logs the answer', function () {
    Http::fake([
        'hooks.example.com/*' => Http::response(['ok' => true]),
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.hook']]]),
    ]);

    $profile = flowDepthProfile();

    $flow = WhatsAppFlow::factory()->for($profile)->create([
        'trigger_keyword' => 'lead',
        'steps' => [
            [
                'id' => 'hook',
                'type' => WhatsAppFlow::STEP_WEBHOOK,
                'url' => 'https://hooks.example.com/lead',
                'payload' => 'New lead: {name}',
            ],
            ['id' => 'done', 'type' => WhatsAppFlow::STEP_MESSAGE, 'body' => 'Thanks!'],
        ],
    ]);

    app(WhatsAppFlowRunner::class)->enroll($profile, '15551234567', 'Ada', $flow, 'lead');
    $this->artisan('whatsapp:run-flows')->assertSuccessful();

    Http::assertSent(fn ($request): bool => $request->url() === 'https://hooks.example.com/lead'
        && $request['message'] === 'New lead: Ada'
        && $request['contact'] === '15551234567');

    $event = WhatsAppFlowEvent::query()->where('node_type', WhatsAppFlow::STEP_WEBHOOK)->firstOrFail();

    expect($flow->sessions()->firstOrFail()->status)->toBe(WhatsAppFlowSession::STATUS_COMPLETED)
        ->and($event->status)->toBe(WhatsAppFlowEvent::STATUS_OK)
        ->and($event->payload['status'])->toBe(200);
});

test('a subflow starts its flow for the same contact', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.sub']]]),
    ]);

    $profile = flowDepthProfile();

    $child = WhatsAppFlow::factory()->for($profile)->create([
        'name' => 'Menu follow-up',
        'trigger_keyword' => 'never',
        'steps' => [['id' => 'menu', 'type' => WhatsAppFlow::STEP_MESSAGE, 'body' => 'Here is the menu.']],
    ]);

    $parent = WhatsAppFlow::factory()->for($profile)->create([
        'name' => 'Lead capture',
        'trigger_keyword' => 'start',
        'steps' => [
            ['id' => 'jump', 'type' => WhatsAppFlow::STEP_SUBFLOW, 'flow_id' => $child->id],
            ['id' => 'bye', 'type' => WhatsAppFlow::STEP_MESSAGE, 'body' => 'All set.'],
        ],
    ]);

    app(WhatsAppFlowRunner::class)->enroll($profile, '15551234567', 'Ada', $parent, 'start');

    $this->artisan('whatsapp:run-flows')->assertSuccessful();
    $this->artisan('whatsapp:run-flows')->assertSuccessful();

    expect($parent->sessions()->firstOrFail()->status)->toBe(WhatsAppFlowSession::STATUS_COMPLETED)
        ->and($child->sessions()->where('contact_phone', '15551234567')->firstOrFail()->status)
        ->toBe(WhatsAppFlowSession::STATUS_COMPLETED);

    Http::assertSent(fn ($request): bool => $request['text']['body'] === 'Here is the menu.');
});

test('an appointment node tags the contact and notes the request', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.booking']]]),
    ]);

    $profile = flowDepthProfile();

    $flow = WhatsAppFlow::factory()->for($profile)->create([
        'trigger_keyword' => 'appointment',
        'steps' => [
            [
                'id' => 'booking',
                'type' => WhatsAppFlow::STEP_APPOINTMENT,
                'body' => 'Send us the day and time you prefer.',
                'name' => 'appointment',
            ],
        ],
    ]);

    app(WhatsAppFlowRunner::class)->enroll($profile, '15551234567', 'Ada', $flow, 'appointment');
    $this->artisan('whatsapp:run-flows')->assertSuccessful();

    $conversation = WhatsAppConversation::query()
        ->where('profile_id', $profile->id)
        ->where('contact_phone', '15551234567')
        ->firstOrFail();

    expect($conversation->tags()->where('name', 'appointment')->exists())->toBeTrue()
        ->and($conversation->notes()->count())->toBe(1)
        ->and(data_get($flow->sessions()->firstOrFail()->context, 'appointment_requested_at'))->not->toBeNull();
});

test('stale runs are stopped while fresh ones keep going', function () {
    $profile = flowDepthProfile();

    $flow = WhatsAppFlow::factory()->for($profile)->create([
        'steps' => [['id' => 'hi', 'type' => WhatsAppFlow::STEP_MESSAGE, 'body' => 'Hello.']],
    ]);

    $stale = $flow->sessions()->create([
        'profile_id' => $profile->id,
        'contact_phone' => '15550000001',
        'current_step' => 0,
        'current_node' => 'hi',
        'status' => WhatsAppFlowSession::STATUS_WAITING,
        'context' => [],
        'next_run_at' => null,
    ]);

    $fresh = $flow->sessions()->create([
        'profile_id' => $profile->id,
        'contact_phone' => '15550000002',
        'current_step' => 0,
        'current_node' => 'hi',
        'status' => WhatsAppFlowSession::STATUS_WAITING,
        'context' => [],
        'next_run_at' => null,
    ]);

    DB::table('whatsapp_flow_sessions')
        ->where('id', $stale->id)
        ->update(['updated_at' => now()->subDays(10)]);

    $this->artisan('whatsapp:run-flows')->assertSuccessful();

    expect($stale->refresh()->status)->toBe(WhatsAppFlowSession::STATUS_STOPPED)
        ->and($stale->last_error)->not->toBeNull()
        ->and($fresh->refresh()->status)->toBe(WhatsAppFlowSession::STATUS_WAITING)
        ->and(WhatsAppFlowEvent::query()->where('node_type', 'system')->exists())->toBeTrue();
});

test('the builder stores the new node types', function () {
    $owner = User::factory()->withAllTools()->create();
    $profile = flowDepthProfile(['user_id' => $owner->id]);

    $other = flowDepthProfile();

    $child = WhatsAppFlow::factory()->for($profile)->create(['name' => 'Menu']);

    $this->actingAs($owner->refresh())
        ->post(route('whatsapp.flows.store', ['restaurant' => $profile->username]), [
            'name' => 'Full depth',
            'trigger_type' => WhatsAppFlow::TRIGGER_KEYWORD,
            'trigger_keyword' => 'depth',
            'steps' => [
                ['id' => 'set', 'type' => WhatsAppFlow::STEP_ASSIGN, 'variable' => 'plan', 'value' => 'gold'],
                ['id' => 'ask', 'type' => WhatsAppFlow::STEP_FORM, 'body' => 'Which day?', 'variable' => 'day'],
                ['id' => 'hook', 'type' => WhatsAppFlow::STEP_WEBHOOK, 'url' => 'https://hooks.example.com/x', 'payload' => '{name}'],
                ['id' => 'jump', 'type' => WhatsAppFlow::STEP_SUBFLOW, 'flow_id' => $child->id],
                ['id' => 'meet', 'type' => WhatsAppFlow::STEP_APPOINTMENT, 'body' => 'Book here', 'name' => 'appointment'],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $saved = $profile->whatsappFlows()->where('name', 'Full depth')->firstOrFail();

    expect($saved->steps[0]['variable'])->toBe('plan')
        ->and($saved->steps[1]['variable'])->toBe('day')
        ->and($saved->steps[2]['url'])->toBe('https://hooks.example.com/x')
        ->and($saved->steps[3]['flow_id'])->toBe($child->id)
        ->and($saved->steps[4]['name'])->toBe('appointment');

    $this->actingAs($owner->refresh())
        ->post(route('whatsapp.flows.store', ['restaurant' => $profile->username]), [
            'name' => 'Foreign subflow',
            'trigger_type' => WhatsAppFlow::TRIGGER_KEYWORD,
            'trigger_keyword' => 'other',
            'steps' => [
                ['id' => 'jump', 'type' => WhatsAppFlow::STEP_SUBFLOW, 'flow_id' => WhatsAppFlow::factory()->for($other)->create()->id],
            ],
        ])
        ->assertSessionHasErrors('steps');
});

test('an assign node needs a variable name', function () {
    $owner = User::factory()->withAllTools()->create();
    $profile = flowDepthProfile(['user_id' => $owner->id]);

    $this->actingAs($owner->refresh())
        ->post(route('whatsapp.flows.store', ['restaurant' => $profile->username]), [
            'name' => 'Broken assign',
            'trigger_type' => WhatsAppFlow::TRIGGER_KEYWORD,
            'trigger_keyword' => 'broken',
            'steps' => [
                ['id' => 'set', 'type' => WhatsAppFlow::STEP_ASSIGN, 'value' => 'gold'],
            ],
        ])
        ->assertSessionHasErrors('steps.0.variable');
});
