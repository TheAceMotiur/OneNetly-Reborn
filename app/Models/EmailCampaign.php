<?php

namespace App\Models;

use Database\Factories\EmailCampaignFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $profile_id
 * @property string $name
 * @property string $subject
 * @property string|null $subject_b
 * @property int $ab_split
 * @property string $body
 * @property string|null $audience_source
 * @property array<int, string>|null $segment_tags
 * @property string $status
 * @property Carbon|null $scheduled_at
 * @property int $sent_count
 * @property int $failed_count
 * @property int $opens
 * @property int $clicks
 * @property int $unique_opens
 * @property int $unique_clicks
 * @property Carbon|null $sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'profile_id', 'name', 'subject', 'subject_b', 'ab_split', 'body',
    'audience_source', 'segment_tags', 'status', 'scheduled_at',
    'sent_count', 'failed_count', 'opens', 'clicks', 'unique_opens', 'unique_clicks', 'sent_at',
])]
class EmailCampaign extends Model
{
    /** @use HasFactory<EmailCampaignFactory> */
    use HasFactory;

    /**
     * The audiences a campaign can be sent to. A null source sends to everyone.
     *
     * @var array<string, string>
     */
    public const AUDIENCES = [
        'all' => 'Everyone',
        'public_page' => 'Public page signups',
        'order' => 'Customers who ordered',
        'reservation' => 'Guests who booked a table',
        'manual' => 'Addresses added by hand',
        'tags' => 'Subscribers with tags',
    ];

    /**
     * The statuses a campaign moves through.
     */
    public const STATUS_DRAFT = 'draft';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'email_campaigns';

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
     * Opens and clicks recorded for this campaign.
     *
     * @return HasMany<EmailCampaignEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(EmailCampaignEvent::class);
    }

    /**
     * Pick the subject variant for one subscriber. Without a B subject every
     * recipient receives the original.
     */
    public function variantFor(string $email): string
    {
        if (blank($this->subject_b)) {
            return 'a';
        }

        return (crc32(mb_strtolower($email)) % 100) < max(1, min(99, $this->ab_split)) ? 'a' : 'b';
    }

    /**
     * The subject line one subscriber should receive.
     */
    public function subjectFor(string $email): string
    {
        return $this->variantFor($email) === 'b'
            ? (string) $this->subject_b
            : $this->subject;
    }

    /**
     * The percentage of delivered emails that were opened.
     */
    public function openRate(): float
    {
        return $this->sent_count > 0
            ? round(($this->unique_opens / $this->sent_count) * 100, 1)
            : 0.0;
    }

    /**
     * The percentage of delivered emails that were clicked.
     */
    public function clickRate(): float
    {
        return $this->sent_count > 0
            ? round(($this->unique_clicks / $this->sent_count) * 100, 1)
            : 0.0;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ab_split' => 'integer',
            'segment_tags' => 'array',
            'sent_count' => 'integer',
            'failed_count' => 'integer',
            'opens' => 'integer',
            'clicks' => 'integer',
            'unique_opens' => 'integer',
            'unique_clicks' => 'integer',
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }
}
