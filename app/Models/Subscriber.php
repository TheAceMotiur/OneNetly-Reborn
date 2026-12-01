<?php

namespace App\Models;

use App\Services\EmailSequenceEnroller;
use Database\Factories\SubscriberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $profile_id
 * @property string $email
 * @property string $token
 * @property string $source
 * @property array<int, string>|null $tags
 * @property string $status
 * @property Carbon|null $confirmed_at
 * @property string|null $confirmation_token
 * @property int $delivery_failures
 * @property Carbon|null $bounced_at
 * @property string|null $bounce_reason
 */
#[Fillable([
    'profile_id', 'email', 'source', 'token', 'tags', 'status', 'confirmed_at',
    'confirmation_token', 'delivery_failures', 'bounced_at', 'bounce_reason',
])]
class Subscriber extends Model
{
    /** @use HasFactory<SubscriberFactory> */
    use HasFactory;

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_PENDING = 'pending';

    public const STATUS_BOUNCED = 'bounced';

    /**
     * The number of delivery failures before an address is suppressed.
     */
    public const BOUNCE_THRESHOLD = 2;

    /**
     * Give every subscriber a token used by the unsubscribe link.
     */
    protected static function booted(): void
    {
        static::creating(function (self $subscriber): void {
            $subscriber->token ??= Str::random(48);
            $subscriber->status ??= self::STATUS_CONFIRMED;

            if ($subscriber->status === self::STATUS_CONFIRMED && $subscriber->confirmed_at === null) {
                $subscriber->confirmed_at = now();
            }
        });

        static::created(function (self $subscriber): void {
            if ($subscriber->isDeliverable()) {
                app(EmailSequenceEnroller::class)->enroll($subscriber);
            }
        });
    }

    /**
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * Drip sequences this subscriber is part of.
     *
     * @return HasMany<EmailSequenceEnrollment, $this>
     */
    public function sequenceEnrollments(): HasMany
    {
        return $this->hasMany(EmailSequenceEnrollment::class);
    }

    /**
     * Only addresses that confirmed and did not bounce.
     *
     * @param  Builder<Subscriber>  $query
     */
    public function scopeDeliverable(Builder $query): void
    {
        $query->where('status', self::STATUS_CONFIRMED);
    }

    /**
     * Determine whether the address may receive email.
     */
    public function isDeliverable(): bool
    {
        return $this->status === self::STATUS_CONFIRMED && $this->bounced_at === null;
    }

    /**
     * Turn a comma-separated list into clean, unique tags.
     *
     * @return list<string>
     */
    public static function normaliseTags(array|string|null $value): array
    {
        if ($value === null) {
            return [];
        }

        $parts = is_array($value) ? $value : (preg_split('/[,;]+/', $value) ?: []);
        $tags = [];

        foreach ($parts as $part) {
            $tag = mb_strtolower(trim((string) $part));

            if ($tag === '') {
                continue;
            }

            $tags[] = mb_substr($tag, 0, 30);
        }

        return array_values(array_unique(array_slice($tags, 0, 20)));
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
            'confirmed_at' => 'datetime',
            'delivery_failures' => 'integer',
            'bounced_at' => 'datetime',
        ];
    }
}
