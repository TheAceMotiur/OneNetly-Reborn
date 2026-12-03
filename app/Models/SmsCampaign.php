<?php

namespace App\Models;

use Database\Factories\SmsCampaignFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A marketing text sent to a group of this page's phone contacts.
 *
 * @property int $id
 * @property int $profile_id
 * @property string $name
 * @property string $message
 * @property string $audience
 * @property string|null $segment
 * @property string $status
 * @property int $sent_count
 * @property int $failed_count
 * @property int $skipped_count
 * @property Carbon|null $scheduled_at
 * @property Carbon|null $sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'profile_id', 'name', 'message', 'audience', 'segment', 'status',
    'sent_count', 'failed_count', 'skipped_count', 'scheduled_at', 'sent_at',
])]
class SmsCampaign extends Model
{
    /** @use HasFactory<SmsCampaignFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_SENDING = 'sending';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const AUDIENCE_ALL = 'all';

    public const AUDIENCE_TAG = 'tag';

    public const AUDIENCE_SOURCE = 'source';

    /**
     * The audience choices shown in the interface.
     *
     * @var array<string, string>
     */
    public const AUDIENCES = [
        self::AUDIENCE_ALL => 'Everyone opted in',
        self::AUDIENCE_TAG => 'Contacts with a tag',
        self::AUDIENCE_SOURCE => 'Contacts from one source',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'sms_campaigns';

    /**
     * The page that owns this campaign.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * One row per number the campaign reached.
     *
     * @return HasMany<SmsCampaignRecipient, $this>
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(SmsCampaignRecipient::class);
    }

    /**
     * Whether the campaign can still be sent or scheduled.
     */
    public function isSendable(): bool
    {
        return in_array($this->status, [
            self::STATUS_DRAFT,
            self::STATUS_SCHEDULED,
            self::STATUS_FAILED,
            self::STATUS_CANCELLED,
        ], true);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sent_count' => 'integer',
            'failed_count' => 'integer',
            'skipped_count' => 'integer',
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }
}
