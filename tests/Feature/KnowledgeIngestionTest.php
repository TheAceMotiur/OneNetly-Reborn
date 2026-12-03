<?php

use App\Models\AiUsage;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeDocument;
use App\Models\User;
use App\Services\SettingsService;
use App\Support\Ai\KnowledgeRetriever;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

/**
 * Turn the assistant on so a Google key can read documents.
 */
function enableKnowledgeAi(): void
{
    app(SettingsService::class)->setMany(['ai_enabled' => true]);
    aiKey('google-key', ['gemini-2.5-flash'], 0, 'Primary');
}

test('pasted text is indexed into searchable passages', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('knowledge.documents.store'), [
            'source_type' => 'text',
            'title' => 'Opening hours',
            'content' => str_repeat('The kitchen serves breakfast from seven until eleven every morning. ', 60),
        ])
        ->assertRedirect();

    $document = KnowledgeDocument::query()->firstOrFail();

    expect($document->status)->toBe(KnowledgeDocument::STATUS_READY)
        ->and($document->chunk_count)->toBeGreaterThan(0)
        ->and($document->embedded_count)->toBe(0)
        ->and($document->indexed_at)->not->toBeNull();

    $context = app(KnowledgeRetriever::class)->contextFor($user, 'When is breakfast served?');

    expect($context['business_facts'] ?? '')->toContain('breakfast');

    $this->actingAs($user)
        ->get(route('knowledge.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('knowledge/Index')
            ->has('documents', 1)
            ->where('documents.0.status', 'ready'));

    $stranger = User::factory()->create();

    expect(app(KnowledgeRetriever::class)->contextFor($stranger, 'When is breakfast served?'))->toBe([]);
});

test('a web page is read without its scripts or markup', function () {
    Http::fake([
        'example.com/*' => Http::response(
            '<html><head><title>Cafe Menu</title><script>alert("nope")</script></head>'
            .'<body><h1>Drinks</h1><p>Flat white costs 18 QAR.</p></body></html>',
        ),
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('knowledge.documents.store'), [
            'source_type' => 'url',
            'source_url' => 'https://example.com/menu',
        ])
        ->assertRedirect();

    $document = KnowledgeDocument::query()->firstOrFail();
    $content = $document->chunks()->firstOrFail()->content;

    expect($document->status)->toBe(KnowledgeDocument::STATUS_READY)
        ->and($document->title)->toBe('Cafe Menu')
        ->and($content)->toContain('Flat white costs 18 QAR.')
        ->and($content)->not->toContain('alert');
});

test('a pdf is read with google ai and its passages are embedded', function () {
    enableKnowledgeAi();

    Http::fake(function (Request $request) {
        if (str_contains($request->url(), 'batchEmbedContents')) {
            $count = count((array) $request['requests']);

            return Http::response([
                'embeddings' => array_fill(0, $count, ['values' => [0.5, 0.5, 0.25]]),
            ]);
        }

        return Http::response([
            'candidates' => [['content' => ['parts' => [[
                'text' => 'Refunds are accepted within seven days with a receipt.',
            ]]]]],
        ]);
    });

    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('knowledge.documents.store'), [
            'source_type' => 'pdf',
            'title' => 'Refund policy',
            'file' => UploadedFile::fake()->createWithContent('refunds.pdf', "%PDF-1.4\nRefund policy: refunds are accepted within seven days with a receipt.\n%%EOF"),
        ])
        ->assertRedirect();

    $document = KnowledgeDocument::query()->firstOrFail();
    $chunk = $document->chunks()->firstOrFail();

    expect($document->status)->toBe(KnowledgeDocument::STATUS_READY)
        ->and($document->embedded_count)->toBe(1)
        ->and($chunk->content)->toContain('Refunds are accepted')
        ->and($chunk->embedding)->toHaveCount(3);
});

test('a pdf without an ai key fails with a readable message', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('knowledge.documents.store'), [
            'source_type' => 'pdf',
            'file' => UploadedFile::fake()->createWithContent('menu.pdf', "%PDF-1.4\nOur menu.\n%%EOF"),
        ])
        ->assertSessionHasErrors('source_type');

    expect(KnowledgeDocument::query()->firstOrFail()->status)
        ->toBe(KnowledgeDocument::STATUS_FAILED);
});

test('embeddings find a passage that shares no keywords with the question', function () {
    enableKnowledgeAi();

    Http::fake(function (Request $request) {
        $texts = collect((array) $request['requests'])
            ->map(fn (array $item): string => (string) ($item['content']['parts'][0]['text'] ?? ''));

        $vectors = $texts->map(function (string $text): array {
            $lower = mb_strtolower($text);

            if (str_contains($lower, 'returned') || str_contains($lower, 'money')) {
                return ['values' => [1.0, 0.0, 0.0]];
            }

            return ['values' => [0.0, 1.0, 0.0]];
        });

        return Http::response(['embeddings' => $vectors->all()]);
    });

    $user = User::factory()->create();

    $refunds = KnowledgeDocument::factory()->for($user)->create(['title' => 'Refund policy']);
    $refunds->chunks()->create([
        'user_id' => $user->id,
        'position' => 0,
        'content' => 'Items may be returned within seven days.',
        'embedding' => [1.0, 0.0, 0.0],
    ]);

    $parking = KnowledgeDocument::factory()->for($user)->create(['title' => 'Parking']);
    $parking->chunks()->create([
        'user_id' => $user->id,
        'position' => 0,
        'content' => 'There are twenty spaces behind the building.',
        'embedding' => [0.0, 1.0, 0.0],
    ]);

    $context = app(KnowledgeRetriever::class)->contextFor($user, 'Can I get my money back?');

    expect($context['business_facts'] ?? '')
        ->toContain('returned within seven days')
        ->not->toContain('twenty spaces');
});

test('a source belongs to its owner and takes its passages with it', function () {
    $user = User::factory()->create();
    $document = KnowledgeDocument::factory()->for($user)->create();

    $document->chunks()->create([
        'user_id' => $user->id,
        'position' => 0,
        'content' => 'Private passage.',
    ]);

    $this->actingAs(User::factory()->create())
        ->delete(route('knowledge.documents.destroy', $document))
        ->assertNotFound();

    $this->actingAs($user)
        ->delete(route('knowledge.documents.destroy', $document))
        ->assertRedirect();

    expect(KnowledgeDocument::query()->exists())->toBeFalse()
        ->and(KnowledgeChunk::query()->exists())->toBeFalse();
});

test('an unreadable link is reported without creating passages', function () {
    Http::fake([
        'example.com/*' => Http::response('Not found', 404),
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('knowledge.documents.store'), [
            'source_type' => 'url',
            'source_url' => 'https://example.com/gone',
        ])
        ->assertSessionHasErrors('source_type');

    expect(KnowledgeDocument::query()->firstOrFail()->status)
        ->toBe(KnowledgeDocument::STATUS_FAILED)
        ->and(KnowledgeChunk::query()->count())->toBe(0);
});

test('the usage page reports cost, latency and failures for the signed-in owner', function () {
    $user = User::factory()->create();

    AiUsage::factory()->for($user)->create([
        'feature' => 'bio',
        'latency_ms' => 800,
        'input_tokens' => 100,
        'output_tokens' => 50,
        'cost_usd' => 0.0002,
    ]);

    AiUsage::factory()->for($user)->failed()->create([
        'feature' => 'bio',
        'input_tokens' => 0,
        'output_tokens' => 0,
        'latency_ms' => 200,
    ]);

    AiUsage::factory()->for(User::factory())->create([
        'cost_usd' => 9,
        'latency_ms' => 5000,
    ]);

    $this->actingAs($user)
        ->get(route('ai.usage'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('ai/usage/Index')
            ->where('summary.runs', 2)
            ->where('summary.ok', 1)
            ->where('summary.failed', 1)
            ->where('summary.tokens', 150)
            ->where('summary.avg_latency', 500)
            ->where('features.0.feature', 'bio')
            ->where('features.0.runs', 2)
            ->has('runs', 2));
});
