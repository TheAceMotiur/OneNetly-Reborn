<?php

namespace App\Http\Controllers\Ai;

use App\Http\Controllers\Controller;
use App\Models\BusinessKnowledge;
use App\Models\KnowledgeDocument;
use App\Models\User;
use App\Services\Ai\AiAssistant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KnowledgeController extends Controller
{
    /**
     * List the facts the assistant may use.
     */
    public function index(Request $request): Response
    {
        $user = $this->user($request);

        return Inertia::render('knowledge/Index', [
            'entries' => BusinessKnowledge::query()
                ->where('user_id', $user->id)
                ->latest('id')
                ->get()
                ->map(fn (BusinessKnowledge $entry): array => [
                    'id' => $entry->id,
                    'title' => $entry->title,
                    'content' => $entry->content,
                    'is_active' => $entry->is_active,
                    'updated_at' => $entry->updated_at?->toDayDateTimeString(),
                ])
                ->all(),
            'documents' => KnowledgeDocument::query()
                ->where('user_id', $user->id)
                ->latest('id')
                ->get()
                ->map(fn (KnowledgeDocument $document): array => [
                    'id' => $document->id,
                    'title' => $document->title,
                    'source_type' => $document->source_type,
                    'source_label' => $document->sourceLabel(),
                    'source_ref' => $document->source_ref,
                    'status' => $document->status,
                    'error' => $document->error,
                    'chunk_count' => $document->chunk_count,
                    'embedded_count' => $document->embedded_count,
                    'indexed_at' => $document->indexed_at?->toDayDateTimeString(),
                ])
                ->all(),
            'aiEnabled' => app(AiAssistant::class)->enabled(),
        ]);
    }

    /**
     * Add a fact sheet.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $data = $this->validated($request);

        $user->knowledge()->create($data);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Fact added. The assistant will use it in replies.'),
        ]);

        return back();
    }

    /**
     * Update a fact sheet.
     */
    public function update(Request $request, BusinessKnowledge $entry): RedirectResponse
    {
        $user = $this->user($request);

        abort_unless($entry->user_id === $user->id, 404);

        $entry->update($this->validated($request));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Fact updated.'),
        ]);

        return back();
    }

    /**
     * Delete a fact sheet.
     */
    public function destroy(Request $request, BusinessKnowledge $entry): RedirectResponse
    {
        $user = $this->user($request);

        abort_unless($entry->user_id === $user->id, 404);

        $entry->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Fact removed.'),
        ]);

        return back();
    }

    /**
     * Validate one fact sheet.
     *
     * @return array{title: string, content: string, is_active: bool}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'content' => ['required', 'string', 'max:4000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return [
            'title' => $data['title'],
            'content' => $data['content'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
    }

    /**
     * The signed-in owner.
     */
    private function user(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
