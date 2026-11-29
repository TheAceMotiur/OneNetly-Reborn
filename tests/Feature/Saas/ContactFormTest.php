<?php

use App\Mail\ProfileContactMessage;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

function contactBlockOn(Profile $profile): Profile
{
    $profile->blocks()->create([
        'type' => 'contact',
        'position' => 0,
        'is_active' => true,
    ]);

    return $profile;
}

test('the contact form only appears when a page adds the block', function () {
    $profile = Profile::factory()->create();

    $this->get(route('bio.show', $profile->username))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('bio/Show')
            ->has('blocks', 0));

    $this->post(route('bio.contact', $profile->username), [
        'name' => 'Jane',
        'email' => 'jane@example.com',
        'message' => 'Hello',
    ])->assertNotFound();
});

test('a hidden contact block does not accept messages', function () {
    $profile = Profile::factory()->create();
    $profile->blocks()->create([
        'type' => 'contact',
        'position' => 0,
        'is_active' => false,
    ]);

    $this->post(route('bio.contact', $profile->username), [
        'name' => 'Jane',
        'email' => 'jane@example.com',
        'message' => 'Hello',
    ])->assertNotFound();
});

test('a visitor message is emailed to the page owner', function () {
    Mail::fake();

    $owner = User::factory()->create(['email' => 'owner@example.com']);
    $profile = contactBlockOn(Profile::factory()->for($owner)->create());

    $this->post(route('bio.contact', $profile->username), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'message' => 'Hello there!',
        'website' => '',
    ])->assertRedirect();

    Mail::assertSent(ProfileContactMessage::class, function (ProfileContactMessage $mail) use ($owner): bool {
        return $mail->hasTo($owner->email)
            && $mail->senderEmail === 'jane@example.com'
            && $mail->messageBody === 'Hello there!';
    });
});

test('the contact email renders visitor content without raw html', function () {
    $profile = Profile::factory()->create();

    $mail = new ProfileContactMessage(
        senderName: 'Jane Doe',
        senderEmail: 'jane@example.com',
        messageBody: '<script>alert(1)</script>',
        profile: $profile,
    );

    $html = (string) $mail->render();

    expect($html)
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->not->toContain('<script>alert(1)</script>');
});

test('contact messages are validated', function () {
    Mail::fake();

    $profile = contactBlockOn(Profile::factory()->create());

    $this->post(route('bio.contact', $profile->username), [
        'name' => '',
        'email' => 'not-an-email',
        'message' => '',
    ])->assertSessionHasErrors(['name', 'email', 'message']);

    Mail::assertNothingSent();
});

test('honeypot submissions are silently ignored', function () {
    Mail::fake();

    $profile = contactBlockOn(Profile::factory()->create());

    $this->post(route('bio.contact', $profile->username), [
        'name' => 'Spam',
        'email' => 'spam@example.com',
        'message' => 'Buy now',
        'website' => 'http://spam.test',
    ])->assertRedirect();

    Mail::assertNothingSent();
});

test('hidden pages cannot receive messages', function () {
    Mail::fake();

    $profile = contactBlockOn(Profile::factory()->unpublished()->create());

    $this->post(route('bio.contact', $profile->username), [
        'name' => 'Jane',
        'email' => 'jane@example.com',
        'message' => 'Hello',
    ])->assertNotFound();

    Mail::assertNothingSent();
});

test('owners add the contact form and email signup from the blocks page', function () {
    $user = User::factory()->create();
    $profile = Profile::factory()->for($user)->create();

    $this->actingAs($user)
        ->get(route('bio.blocks'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('bio/Blocks')
            ->where('types.contact', 'Contact form')
            ->where('types.subscribe', 'Email signup'));

    $this->actingAs($user)
        ->post(route('bio.blocks.store'), ['type' => 'contact'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->post(route('bio.blocks.store'), ['type' => 'subscribe'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->get(route('bio.show', $profile->username))
        ->assertInertia(fn (Assert $page) => $page
            ->component('bio/Show')
            ->has('blocks', 2)
            ->where('blocks.0.type', 'contact')
            ->where('blocks.1.type', 'subscribe'));
});
