<?php

namespace App\Models;

use Database\Factories\KnowledgeDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One ingested knowledge source: pasted text, a web page, a sitemap or a PDF.
 *
 * Its chunks are what the assistant actually reads; this row tracks where the
 * text came from and whether indexing finished.
 *
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string $source_type
 * @property string|null $source_ref
 * @property string $status
 * @property string|null $error
 * @property int $chunk_count
 * @property int $embedded_count
 * @property Carbon|null $indexed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'user_id', 'title', 'source_type', 'source_ref', 'status', 'error',
    'chunk_count', 'embedded_count', 'indexed_at',
])]
class KnowledgeDocument extends Model
{
    /** @use HasFactory<KnowledgeDocumentFactory> */
    use HasFactory;

    public const TYPE_TEXT = 'text';

    public const TYPE_URL = 'url';

    public const TYPE_SITEMAP = 'sitemap';

    public const TYPE_PDF = 'pdf';

    public const STATUS_READY = 'ready';

    public const STATUS_FAILED = 'failed';

    /**
     * The account that owns this source.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The passages built from this source.
     *
     * @return HasMany<KnowledgeChunk, $this>
     */
    public function chunks(): HasMany
    {
        return $this->hasMany(KnowledgeChunk::class)->orderBy('position');
    }

    /**
     * Whether the source finished indexing.
     */
    public function isReady(): bool
    {
        return $this->status === self::STATUS_READY;
    }

    /**
     * A short label for the source type shown in the interface.
     */
    public function sourceLabel(): string
    {
        return match ($this->source_type) {
            self::TYPE_URL => 'Website page',
            self::TYPE_SITEMAP => 'Sitemap',
            self::TYPE_PDF => 'PDF',
            default => 'Pasted text',
        };
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'chunk_count' => 'integer',
            'embedded_count' => 'integer',
            'indexed_at' => 'datetime',
        ];
    }
}
