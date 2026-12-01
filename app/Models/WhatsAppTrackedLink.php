<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $profile_id
 * @property int|null $whatsapp_campaign_id
 * @property string $token
 * @property string $target_url
 * @property int $clicks
 */
#[Fillable(['profile_id', 'whatsapp_campaign_id', 'token', 'target_url', 'clicks'])]
class WhatsAppTrackedLink extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'whatsapp_tracked_links';

    /**
     * The page that owns this link.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * Resolve redirects by their public token.
     */
    public function getRouteKeyName(): string
    {
        return 'token';
    }

    /**
     * Find or create a tracked link for a target URL.
     */
    public static function forUrl(Profile $profile, string $url, ?int $campaignId = null): self
    {
        return self::query()->firstOrCreate(
            [
                'profile_id' => $profile->id,
                'target_url' => $url,
            ],
            [
                'whatsapp_campaign_id' => $campaignId,
                'token' => Str::random(32),
            ],
        );
    }

    /**
     * Record one click and return the destination.
     */
    public function tap(): string
    {
        $this->increment('clicks');

        return $this->target_url;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'clicks' => 'integer',
        ];
    }
}
