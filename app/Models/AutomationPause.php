<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A conversation where a human took over, so automations stay quiet.
 *
 * @property int $id
 * @property int $profile_id
 * @property string $platform
 * @property string $contact
 * @property Carbon|null $paused_until
 * @property string|null $reason
 */
#[Fillable(['profile_id', 'platform', 'contact', 'paused_until', 'reason'])]
class AutomationPause extends Model
{
    /**
     * How long a manual reply keeps the bots away.
     */
    public const HOURS_AFTER_AGENT_REPLY = 24;

    /**
     * The page this pause belongs to.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * Pause automations for one contact.
     */
    public static function pause(Profile $profile, string $platform, string $contact, ?string $reason = null): self
    {
        return self::query()->updateOrCreate(
            [
                'profile_id' => $profile->id,
                'platform' => $platform,
                'contact' => $contact,
            ],
            [
                'paused_until' => now()->addHours(self::HOURS_AFTER_AGENT_REPLY),
                'reason' => $reason ?? 'agent_replied',
            ],
        );
    }

    /**
     * Determine whether a conversation is being handled by a human.
     */
    public static function blocks(Profile $profile, string $platform, string $contact): bool
    {
        if (trim($contact) === '') {
            return false;
        }

        return self::query()
            ->where('profile_id', $profile->id)
            ->where('platform', $platform)
            ->where('contact', $contact)
            ->where(fn ($query) => $query->whereNull('paused_until')->orWhere('paused_until', '>', now()))
            ->exists();
    }

    /**
     * The conversations currently paused, ready for the dashboard.
     *
     * @return array<int, array{contact: string, paused_until: string|null, reason: string|null}>
     */
    public static function activeFor(Profile $profile, string $platform): array
    {
        return self::query()
            ->where('profile_id', $profile->id)
            ->where('platform', $platform)
            ->where(fn ($query) => $query->whereNull('paused_until')->orWhere('paused_until', '>', now()))
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(fn (self $pause): array => [
                'contact' => $pause->contact,
                'paused_until' => $pause->paused_until?->toDayDateTimeString(),
                'reason' => $pause->reason,
            ])
            ->all();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'paused_until' => 'datetime',
        ];
    }
}
