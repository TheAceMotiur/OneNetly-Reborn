<?php

namespace App\Http\Controllers\Ai;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeDocument;
use App\Models\User;
use App\Services\Ai\KnowledgeIngestFailed;
use App\Services\Ai\KnowledgeIngestor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class KnowledgeDocumentController extends Controller
{
    /**
     * Read a new source into searchable passages.
     */
    public function store(Request $request, KnowledgeIngestor $ingestor): RedirectResponse
    {
        $user = $this->user($request);

        $data = $request->validate([
            'source_type' => ['required', 'string', 'in:text,url,sitemap,pdf'],
            'title' => ['nullable', 'string', 'max:200'],
            'content' => ['required_if:source_type,text', 'nullable', 'string', 'max:50000'],
            'source_url' => ['required_if:source_type,url,sitemap', 'nullable', 'url:http,https', 'max:500'],
            'file' => ['required_if:source_type,pdf', 'nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $title = isset($data['title']) ? trim((string) $data['title']) : '';

        try {
            $document = match ($data['source_type']) {
                KnowledgeDocument::TYPE_URL => $ingestor->ingestUrl($user, $title, (string) $data['source_url']),
                KnowledgeDocument::TYPE_SITEMAP => $ingestor->ingestSitemap($user, $title, (string) $data['source_url']),
                KnowledgeDocument::TYPE_PDF => $ingestor->ingestPdf($user, $title, $this->file($request)),
                default => $ingestor->ingestText($user, $title !== '' ? $title : 'Pasted text', (string) $data['content']),
            };
        } catch (KnowledgeIngestFailed $exception) {
            throw ValidationException::withMessages([
                'source_type' => $exception->getMessage(),
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __(':title is indexed. :count passages are ready for the assistant.', [
                'title' => $document->title,
                'count' => $document->chunk_count,
            ]),
        ]);

        return back();
    }

    /**
     * Remove a source and its passages.
     */
    public function destroy(Request $request, KnowledgeDocument $document): RedirectResponse
    {
        $user = $this->user($request);

        abort_unless($document->user_id === $user->id, 404);

        $document->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Source removed.'),
        ]);

        return back();
    }

    /**
     * The uploaded PDF, which validation already confirmed.
     */
    private function file(Request $request): UploadedFile
    {
        $file = $request->file('file');

        abort_unless($file instanceof UploadedFile, 422);

        return $file;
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
