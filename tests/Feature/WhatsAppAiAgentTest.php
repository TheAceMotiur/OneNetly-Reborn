<?php

use App\Enums\PurchaseStatus;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\Purchase;
use App\Models\User;
use App\Models\WhatsAppAiAgent;
use App\Services\Ai\AiAssistant;
use App\Services\Ai\AutomationResponder;
use Illuminate\Support\Facades\Http;

/**
 * @param  array<string, mixed>  $attributes
 */
function whatsappAgentProfile(array $attributes = []): Profile
{
    $profile = Profile::factory()->create([
        'business_type' => Profile::RESTAURANT_TYPE,
        'is_published' => true,
        'ai_fallback_enabled' => true,
        'ai_fallback_daily_cap' => 50,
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

test('owners can save the ai agent settings', function () {
    $owner = User::factory()->withAllTools()->create();
    $profile = whatsappAgentProfile(['user_id' => $owner->id]);

    $this->actingAs($owner->refresh())
        ->put(route('whatsapp.ai-agent.update', ['restaurant' => $profile->username]), [
            'name' => 'Nadia',
            'tone' => 'warm',
            'persona' => 'A friendly host who knows every dish.',
            'instructions' => 'Ask for the party size before offering a table.',
            'knowledge_enabled' => false,
            'auto_reply' => true,
            'handoff_keywords' => 'manager, complaint',
        ])
        ->assertRedirect();

    $agent = WhatsAppAiAgent::query()->where('profile_id', $profile->id)->first();

    expect($agent?->name)->toBe('Nadia')
        ->and($agent?->tone)->toBe('warm')
        ->and($agent?->knowledge_enabled)->toBeFalse()
        ->and($agent?->handoff_keywords)->toBe('manager, complaint');
});

test('handoff keywords match case-insensitively', function () {
    $agent = WhatsAppAiAgent::factory()->create([
        'handoff_keywords' => 'Manager, refund',
    ]);

    expect($agent->shouldHandOff('I want to speak to the MANAGER'))->toBeTrue()
        ->and($agent->shouldHandOff('Can I get a refund?'))->toBeTrue()
        ->and($agent->shouldHandOff('What time do you open?'))->toBeFalse();
});

test('an agent with auto reply turned off leaves the message for a human', function () {
    Http::fake();

    $profile = whatsappAgentProfile();
    WhatsAppAiAgent::factory()->create([
        'profile_id' => $profile->id,
        'auto_reply' => false,
    ]);

    $this->mock(AiAssistant::class, function ($mock): void {
        $mock->shouldReceive('enabled')->andReturn(true);
        $mock->shouldNotReceive('generate');
    });

    $answered = app(AutomationResponder::class)->respond(
        $profile,
        '15551234567',
        'Do you have a table tonight?',
        'Ada',
    );

    expect($answered)->toBeFalse();
    Http::assertNothingSent();
});

test('a handoff keyword stops the agent from replying', function () {
    Http::fake();

    $profile = whatsappAgentProfile();
    WhatsAppAiAgent::factory()->create([
        'profile_id' => $profile->id,
        'handoff_keywords' => 'complaint',
    ]);

    $this->mock(AiAssistant::class, function ($mock): void {
        $mock->shouldReceive('enabled')->andReturn(true);
        $mock->shouldNotReceive('generate');
    });

    $answered = app(AutomationResponder::class)->respond(
        $profile,
        '15551234567',
        'I have a complaint about last night',
        'Ada',
    );

    expect($answered)->toBeFalse();
    Http::assertNothingSent();
});

test('a conversation reply cap hands the thread to a teammate', function () {
    Http::fake();

    $profile = whatsappAgentProfile();

    WhatsAppAiAgent::factory()->create([
        'profile_id' => $profile->id,
        'auto_reply' => true,
        'max_replies_per_conversation' => 1,
    ]);

    $profile->whatsappMessages()->create([
        'contact_phone' => '15551234567',
        'channel' => 'whatsapp',
        'contact_handle' => '15551234567',
        'direction' => 'outbound',
        'message_type' => 'text',
        'body' => 'Earlier AI reply',
        'status' => 'sent',
        'meta' => ['ai_generated' => true],
    ]);

    $this->mock(AiAssistant::class, function ($mock): void {
        $mock->shouldReceive('enabled')->andReturn(true);
        $mock->shouldNotReceive('generate');
    });

    $answered = app(AutomationResponder::class)->respond(
        $profile,
        '15551234567',
        'And what does the menu cost?',
        'Ada',
    );

    expect($answered)->toBeFalse();
    Http::assertNothingSent();
});
