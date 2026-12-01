<?php

namespace App\Models;

use App\Support\Automations\KeywordMatcher;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A multi-step conversation a page sends on Facebook, Instagram or Twitter.
 *
 * @property int $id
 * @property int $profile_id
 * @property string $platform
 * @property string $name
 * @property string $trigger
 * @property string|null $keywords
 * @property array<int, array{message: string, options?: array<int, array{label: string, next: int}>}> $steps
 * @property bool $is_active
 */
#[Fillable(['profile_id', 'platform', 'name', 'trigger', 'keywords', 'steps', 'is_active'])]
class AutomationFlow extends Model
{
    /**
     * The platforms a flow can run on.
     *
     * @var list<string>
     */
    public const PLATFORMS = ['facebook', 'instagram', 'twitter'];

    /**
     * Platforms that keep a conversation going after the first step.
     *
     * @var list<string>
     */
    public const CONVERSATION_PLATFORMS = ['facebook', 'instagram'];

    /**
     * The page this flow belongs to.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * The conversations currently walking through this flow.
     *
     * @return HasMany<AutomationFlowSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(AutomationFlowSession::class, 'flow_id');
    }

    /**
     * The triggers a platform can use, keyed by stored value.
     *
     * @return array<string, string>
     */
    public static function triggersFor(string $platform): array
    {
        if ($platform === 'twitter') {
            return [
                'mention' => 'New mention',
                'keyword' => 'Keyword in a mention',
            ];
        }

        return [
            'keyword' => 'Keyword in a message',
            'dm' => 'Any incoming message',
            'comment' => 'New comment',
        ];
    }

    /**
     * Only the flows that are switched on.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * One step of the flow, or null when the index is out of range.
     *
     * @return array<string, mixed>|null
     */
    public function step(int $index): ?array
    {
        $step = $this->steps[$index] ?? null;

        return is_array($step) ? $step : null;
    }

    /**
     * Determine whether an incoming message starts this flow.
     */
    public function matches(string $body, KeywordMatcher $matcher): bool
    {
        if ($this->trigger === 'dm') {
            return trim($body) !== '';
        }

        if ($this->trigger === 'comment' || $this->trigger === 'mention') {
            return blank($this->keywords) || $matcher->matches($this->keywords, $body);
        }

        return $matcher->matches($this->keywords, $body);
    }

    /**
     * The array the dashboards send to the flow builder.
     *
     * @return array{id: int, name: string, trigger: string, keywords: string|null, is_active: bool, steps: array<int, mixed>}
     */
    public function payload(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'trigger' => $this->trigger,
            'keywords' => $this->keywords,
            'is_active' => $this->is_active,
            'steps' => $this->steps,
        ];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'steps' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
