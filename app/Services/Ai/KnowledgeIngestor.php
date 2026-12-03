<?php

namespace App\Services\Ai;

use App\Models\KnowledgeDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use SimpleXMLElement;
use Throwable;

/**
 * Reads a knowledge source, splits it into passages and stores their embeddings.
 *
 * Every source is capped so indexing finishes inside one web request: there is
 * no queue worker on the shared host this app ships to, so the work happens
 * while the owner waits and failures are reported on the page.
 */
class KnowledgeIngestor
{
    /**
     * Words per passage, so one passage fits a prompt comfortably.
     */
    private const CHUNK_WORDS = 200;

    /**
     * Words shared by neighbouring passages so a sentence is never cut in half.
     */
    private const CHUNK_OVERLAP = 40;

    /**
     * Passages kept per source; the rest is left out.
     */
    private const MAX_CHUNKS = 120;

    /**
     * Pages fetched from one sitemap.
     */
    private const MAX_PAGES = 8;

    /**
     * Largest PDF accepted, in bytes.
     */
    private const MAX_PDF_BYTES = 10 * 1024 * 1024;

    /**
     * Longest extracted text kept, in characters.
     */
    private const MAX_TEXT_CHARS = 200_000;

    /**
     * Identifies the crawler when fetching a page.
     */
    private const USER_AGENT = 'OnetlyBot/1.0 (+https://onenetly.com)';

    public function __construct(
        private readonly EmbeddingClient $embeddings,
        private readonly AiAssistant $assistant,
    ) {}

    /**
     * Index text the owner pasted.
     */
    public function ingestText(User $user, string $title, string $text): KnowledgeDocument
    {
        $document = $this->create($user, $title, KnowledgeDocument::TYPE_TEXT, null);

        return $this->index($document, $text);
    }

    /**
     * Index one web page.
     */
    public function ingestUrl(User $user, ?string $title, string $url): KnowledgeDocument
    {
        $document = $this->create($user, $title, KnowledgeDocument::TYPE_URL, $url);

        try {
            $html = $this->fetch($url);
            $text = $this->htmlToText($html);
            $document->title = $document->title !== '' ? $document->title : $this->pageTitle($html, $url);
            $document->save();
        } catch (KnowledgeIngestFailed $exception) {
            $this->markFailed($document, $exception);

            throw $exception;
        }

        return $this->index($document, $text);
    }

    /**
     * Index up to eight pages listed in a sitemap.
     */
    public function ingestSitemap(User $user, ?string $title, string $url): KnowledgeDocument
    {
        $document = $this->create($user, $title, KnowledgeDocument::TYPE_SITEMAP, $url);

        $pages = [];

        try {
            $pages = array_slice($this->sitemapPages($this->fetch($url)), 0, self::MAX_PAGES);
        } catch (KnowledgeIngestFailed $exception) {
            $this->markFailed($document, $exception);

            throw $exception;
        }

        if ($pages === []) {
            $this->markFailed($document, new KnowledgeIngestFailed(__('No pages were listed in that sitemap.')));

            throw new KnowledgeIngestFailed(__('No pages were listed in that sitemap.'));
        }

        $parts = [];

        foreach ($pages as $page) {
            try {
                $parts[] = 'Page: '.$page."\n\n".$this->htmlToText($this->fetch($page));
            } catch (KnowledgeIngestFailed) {
                continue;
            }
        }

        if ($document->title === '') {
            $document->title = $this->host($url).' sitemap';
            $document->save();
        }

        return $this->index($document, implode("\n\n", $parts));
    }

    /**
     * Index a PDF by having Gemini read it, which needs no local parser.
     */
    public function ingestPdf(User $user, ?string $title, UploadedFile $file): KnowledgeDocument
    {
        $path = $file->getRealPath();
        $bytes = $path === false ? false : file_get_contents($path);

        if ($bytes === false || $bytes === '') {
            throw new KnowledgeIngestFailed(__('That file could not be read.'));
        }

        if (strlen($bytes) > self::MAX_PDF_BYTES) {
            throw new KnowledgeIngestFailed(__('Keep PDFs under 10 MB, or paste the text instead.'));
        }

        $fallbackTitle = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

        $document = $this->create($user, $title ?? '', KnowledgeDocument::TYPE_PDF, $file->getClientOriginalName());

        if ($document->title === '') {
            $document->title = $fallbackTitle !== '' ? $fallbackTitle : 'PDF document';
            $document->save();
        }

        try {
            $text = $this->pdfText($bytes);
        } catch (KnowledgeIngestFailed $exception) {
            $this->markFailed($document, $exception);

            throw $exception;
        }

        return $this->index($document, $text);
    }

    /**
     * A new document row in the pending state.
     */
    private function create(User $user, string $title, string $type, ?string $sourceRef): KnowledgeDocument
    {
        return KnowledgeDocument::query()->create([
            'user_id' => $user->id,
            'title' => Str::limit(trim($title), 200, ''),
            'source_type' => $type,
            'source_ref' => $sourceRef === null ? null : Str::limit($sourceRef, 490, ''),
            'status' => 'pending',
        ]);
    }

    /**
     * Split the text, embed the passages and mark the source ready.
     */
    private function index(KnowledgeDocument $document, string $text): KnowledgeDocument
    {
        try {
            $text = $this->normalise($text);

            if (mb_strlen($text) < 20) {
                throw new KnowledgeIngestFailed(__('We could not read enough text from that source. Check the link or file and try again.'));
            }

            $passages = $this->chunk($text);

            if ($passages === []) {
                throw new KnowledgeIngestFailed(__('We could not split that source into readable passages.'));
            }

            $vectors = $this->embeddings->embedMany($passages);
            $embedded = 0;

            $document->chunks()->delete();

            foreach ($passages as $position => $content) {
                $vector = $vectors[$position] ?? null;

                if (is_array($vector)) {
                    $embedded++;
                }

                $document->chunks()->create([
                    'user_id' => $document->user_id,
                    'position' => $position,
                    'content' => $content,
                    'embedding' => $vector,
                ]);
            }

            $document->update([
                'status' => KnowledgeDocument::STATUS_READY,
                'error' => null,
                'chunk_count' => count($passages),
                'embedded_count' => $embedded,
                'indexed_at' => now(),
            ]);

            return $document->refresh();
        } catch (KnowledgeIngestFailed $exception) {
            $this->markFailed($document, $exception);

            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            $failed = new KnowledgeIngestFailed(__('Indexing stopped unexpectedly. Try a smaller source, or paste the text instead.'));

            $this->markFailed($document, $failed);

            throw $failed;
        }
    }

    /**
     * Remember why a source failed so the owner can act on it.
     */
    private function markFailed(KnowledgeDocument $document, Throwable $exception): void
    {
        $document->update([
            'status' => KnowledgeDocument::STATUS_FAILED,
            'error' => Str::limit($exception->getMessage(), 480),
            'chunk_count' => 0,
            'embedded_count' => 0,
            'indexed_at' => null,
        ]);
    }

    /**
     * Get a page body, refusing anything that is not a public web address.
     */
    private function fetch(string $url): string
    {
        $this->assertFetchable($url);

        $response = Http::timeout(25)
            ->withHeaders(['User-Agent' => self::USER_AGENT])
            ->get($url);

        if ($response->failed()) {
            throw new KnowledgeIngestFailed(__('That link answered with :status. Check it opens in a browser.', [
                'status' => $response->status(),
            ]));
        }

        return Str::limit($response->body(), 1_500_000, '');
    }

    /**
     * Reject schemes and hosts the server must not reach.
     */
    private function assertFetchable(string $url): void
    {
        $parts = parse_url(trim($url));

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new KnowledgeIngestFailed(__('Enter a full http or https link.'));
        }

        if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.internal')) {
            throw new KnowledgeIngestFailed(__('That address is not reachable from the internet.'));
        }

        $ip = gethostbyname($host);

        if ($ip !== $host
            && filter_var($ip, FILTER_VALIDATE_IP) !== false
            && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            throw new KnowledgeIngestFailed(__('That address is not reachable from the internet.'));
        }
    }

    /**
     * Page URLs from a sitemap, expanding one level of nested sitemaps.
     *
     * @return list<string>
     */
    private function sitemapPages(string $body, int $depth = 0): array
    {
        $xml = @simplexml_load_string($body);

        if (! $xml instanceof SimpleXMLElement) {
            throw new KnowledgeIngestFailed(__('That link is not a readable sitemap. Enter the XML sitemap address.'));
        }

        $pages = [];

        foreach ($xml->url as $node) {
            $location = trim((string) $node->loc);

            if ($location !== '') {
                $pages[$location] = true;
            }
        }

        if ($pages !== [] || $depth > 0) {
            return array_keys($pages);
        }

        $nested = [];

        foreach ($xml->sitemap as $node) {
            $location = trim((string) $node->loc);

            if ($location !== '') {
                $nested[$location] = true;
            }
        }

        foreach (array_slice(array_keys($nested), 0, 2) as $child) {
            if (count($pages) >= self::MAX_PAGES) {
                break;
            }

            try {
                foreach ($this->sitemapPages($this->fetch($child), $depth + 1) as $page) {
                    $pages[$page] = true;
                }
            } catch (KnowledgeIngestFailed) {
                continue;
            }
        }

        return array_slice(array_keys($pages), 0, self::MAX_PAGES);
    }

    /**
     * Visible text from an HTML page.
     */
    private function htmlToText(string $html): string
    {
        $html = (string) preg_replace('/<(script|style|noscript|template)\b[^>]*>.*?<\/\1>/is', ' ', $html);
        $html = (string) preg_replace('/<br\s*\/?>|<\/(p|div|li|h[1-6]|tr|section|article|header|footer)>/i', "\n", $html);

        return html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * The page title from its markup, or the host when there is none.
     */
    private function pageTitle(string $html, string $url): string
    {
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $matches) === 1) {
            $title = trim(html_entity_decode(strip_tags($matches[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            if ($title !== '') {
                return Str::limit($title, 200, '');
            }
        }

        return $this->host($url);
    }

    /**
     * The host of a URL, without a leading www.
     */
    private function host(string $url): string
    {
        $host = (string) parse_url($url, PHP_URL_HOST);

        return $host === '' ? 'Knowledge source' : preg_replace('/^www\./i', '', $host);
    }

    /**
     * Text read from a PDF by Gemini, so no PDF parser is needed on the host.
     */
    private function pdfText(string $bytes): string
    {
        $provider = $this->assistant->primaryProvider();

        if (! $provider instanceof GoogleAiStudio) {
            throw new KnowledgeIngestFailed(__('Reading PDFs uses Google AI. Add a key in Admin, Settings, AI, or paste the text instead.'));
        }

        try {
            return $provider->extractText(base64_encode($bytes), 'application/pdf');
        } catch (AiRequestFailed $exception) {
            throw new KnowledgeIngestFailed($exception->quotaExhausted()
                ? __('The AI key reached its quota, so the PDF was not read. Try again later, or paste the text.')
                : __('The PDF could not be read. Try a text-based PDF, or paste the text instead.'));
        }
    }

    /**
     * Flatten whitespace so passages split cleanly.
     */
    private function normalise(string $text): string
    {
        $text = str_replace(["\r\n", "\r", "\u{00A0}"], ["\n", "\n", ' '], $text);
        $text = (string) preg_replace('/[ \t]+/u', ' ', $text);
        $text = (string) preg_replace('/\n{3,}/', "\n\n", $text);

        return Str::limit(trim($text), self::MAX_TEXT_CHARS, '');
    }

    /**
     * Overlapping word windows from the text.
     *
     * @return list<string>
     */
    private function chunk(string $text): array
    {
        $words = preg_split('/\s+/', trim($text)) ?: [];

        if ($words === []) {
            return [];
        }

        $step = self::CHUNK_WORDS - self::CHUNK_OVERLAP;
        $passages = [];
        $total = count($words);

        for ($start = 0; $start < $total && count($passages) < self::MAX_CHUNKS; $start += $step) {
            $content = trim(implode(' ', array_slice($words, $start, self::CHUNK_WORDS)));

            if ($content !== '') {
                $passages[] = $content;
            }

            if ($start + self::CHUNK_WORDS >= $total) {
                break;
            }
        }

        return $passages;
    }
}
