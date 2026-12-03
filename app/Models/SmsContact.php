<?php

namespace App\Models;

use Database\Factories\SmsContactFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A phone number this page may text, with its marketing consent.
 *
 * @property int $id
 * @property int $profile_id
 * @property string $phone
 * @property string|null $name
 * @property array<int, string>|null $tags
 * @property bool $opted_in
 * @property string $source
 * @property Carbon|null $last_messaged_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['profile_id', 'phone', 'name', 'tags', 'opted_in', 'source', 'last_messaged_at'])]
class SmsContact extends Model
{
    /** @use HasFactory<SmsContactFactory> */
    use HasFactory;

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_CSV = 'csv';

    public const SOURCE_ORDER = 'order';

    public const SOURCE_BOOKING = 'booking';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'sms_contacts';

    /**
     * The page that owns this number.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * Numbers the owner marked as consented to marketing texts.
     *
     * @param  Builder<SmsContact>  $query
     */
    public function scopeOptedIn(Builder $query): void
    {
        $query->where('opted_in', true);
    }

    /**
     * Keep only digits, keeping a leading plus for international numbers.
     */
    public static function normalisePhone(?string $phone): string
    {
        $digits = preg_replace('/[^\d+]/', '', trim((string) $phone)) ?? '';
        $plus = str_starts_with($digits, '+');
        $digits = preg_replace('/\D/', '', $digits) ?? '';

        if (strlen($digits) < 7) {
            return '';
        }

        return ($plus ? '+' : '').substr($digits, 0, 24);
    }

    /**
     * Turn a comma-separated list into clean, unique tags.
     *
     * @return list<string>
     */
    public static function normaliseTags(array|string|null $value, int $limit = 20): array
    {
        if ($value === null) {
            return [];
        }

        $parts = is_array($value) ? $value : (preg_split('/[,;|]+/', $value) ?: []);
        $tags = [];

        foreach ($parts as $part) {
            $tag = mb_strtolower(trim((string) $part));

            if ($tag === '') {
                continue;
            }

            $tags[] = mb_substr($tag, 0, 30);
        }

        return array_values(array_unique(array_slice($tags, 0, $limit)));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'opted_in' => 'boolean',
            'last_messaged_at' => 'datetime',
        ];
    }
}
