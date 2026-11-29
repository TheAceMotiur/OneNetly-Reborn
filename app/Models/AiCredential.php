<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * One API key the assistant may call, in the order it should be tried.
 *
 * A key that reports an exhausted provider quota is frozen for a day so the
 * next key answers instead of retrying the same depleted one.
 */
class AiCredential extends Model
{
    /**
     * How long an exhausted key stays out of rotation.
     */
    public const FREEZE_HOURS = 24;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'provider',
        'label',
        'model',
        'api_key',
        'position',
        'frozen_until',
        'frozen_reason',
        'last_error',
        'last_used_at',
    ];

    /**
     * The attributes that should be hidden from serialization.
     *
     * @var list<string>
     */
    protected $hidden = ['api_key'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'frozen_until' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }

    /**
     * Order keys the way the assistant should try them.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('id');
    }

    /**
     * Whether the key is inside its cooldown window.
     */
    public function isFrozen(): bool
    {
        return $this->frozen_until !== null && $this->frozen_until->isFuture();
    }

    /**
     * Take the key out of rotation for a day.
     */
    public function freeze(string $reason, ?string $detail = null): void
    {
        $this->forceFill([
            'frozen_until' => now()->addHours(self::FREEZE_HOURS),
            'frozen_reason' => Str::limit($reason, 240),
            'last_error' => $detail === null || trim($detail) === '' ? null : Str::limit($detail, 1000),
        ])->save();
    }

    /**
     * Put the key back at the front of the queue by clearing its cooldown.
     */
    public function unfreeze(): void
    {
        $this->forceFill([
            'frozen_until' => null,
            'frozen_reason' => null,
            'last_error' => null,
        ])->save();
    }

    /**
     * The key as shown in admin, with only the last four characters visible.
     */
    public function maskedKey(): string
    {
        $key = (string) $this->api_key;

        return $key === '' ? '' : '••••'.Str::substr($key, -4);
    }
}
