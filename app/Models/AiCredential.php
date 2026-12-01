<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * One Google AI Studio key the assistant may call, in the order it is tried.
 *
 * Each key lists the Gemini models it may use. A model that reports an
 * exhausted quota rests for a day so the next model answers instead, and the
 * whole key is frozen once every one of its models is resting.
 *
 * @property int $id
 * @property string $provider
 * @property string|null $label
 * @property string|null $model
 * @property array<int, mixed>|null $models
 * @property string $api_key
 * @property int $position
 * @property Carbon|null $frozen_until
 * @property string|null $frozen_reason
 * @property string|null $last_error
 * @property Carbon|null $last_used_at
 */
class AiCredential extends Model
{
    /**
     * How long an exhausted model stays out of rotation.
     */
    public const FREEZE_HOURS = 24;

    /**
     * The model used by keys saved before models could be selected.
     */
    public const DEFAULT_MODEL = 'gemini-2.5-flash';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'provider',
        'label',
        'model',
        'models',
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
            'models' => 'array',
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
     * The models this key may call, in the order they should be tried.
     *
     * @return list<string>
     */
    public function modelList(): array
    {
        $models = is_array($this->models) ? $this->models : [];

        if ($models === []) {
            $legacy = trim((string) $this->model);

            $models = $legacy !== '' ? [$legacy] : [self::DEFAULT_MODEL];
        }

        $selected = [];

        foreach ($models as $model) {
            if (! is_string($model)) {
                continue;
            }

            $model = trim($model);

            if ($model !== '' && ! in_array($model, $selected, true)) {
                $selected[] = $model;
            }
        }

        return $selected === [] ? [self::DEFAULT_MODEL] : $selected;
    }

    /**
     * Whether the key is inside its cooldown window.
     */
    public function isFrozen(): bool
    {
        return $this->frozen_until !== null && $this->frozen_until->isFuture();
    }

    /**
     * Whether one of the key's models is resting after a quota error.
     */
    public function isModelCooling(string $model): bool
    {
        return Cache::has($this->cooldownKey($model));
    }

    /**
     * Rest one model for a day while the key's other models keep working.
     */
    public function coolModel(string $model, ?string $detail = null): void
    {
        Cache::put($this->cooldownKey($model), true, now()->addHours(self::FREEZE_HOURS));

        $detail = trim((string) $detail);

        $this->forceFill([
            'last_error' => $detail === '' ? $this->last_error : Str::limit($detail, 1000),
        ])->save();
    }

    /**
     * Whether every selected model is resting, so the key itself is out.
     */
    public function allModelsCooling(): bool
    {
        foreach ($this->modelList() as $model) {
            if (! $this->isModelCooling($model)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Clear every model cooldown, putting the key back in rotation.
     */
    public function clearModelCooldowns(): void
    {
        foreach ($this->modelList() as $model) {
            Cache::forget($this->cooldownKey($model));
        }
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
        $this->clearModelCooldowns();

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

    /**
     * The cache key that marks one model of this key as resting.
     */
    private function cooldownKey(string $model): string
    {
        return 'ai:cooling:'.$this->getKey().':'.sha1($model);
    }
}
