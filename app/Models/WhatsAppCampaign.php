<?php

namespace App\Models;

use Database\Factories\WhatsAppCampaignFactory;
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
 * @property string|null $message
 * @property string|null $template_name
 * @property string $language
 * @property string $audience
 * @property string $status
 * @property int $sent_count
 * @property int $failed_count
 * @property Carbon|null $sent_at
 * @property Carbon|null $scheduled_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'profile_id', 'name', 'message', 'template_name', 'language', 'audience',
    'status', 'sent_count', 'failed_count', 'sent_at', 'scheduled_at',
])]
class WhatsAppCampaign extends Model
{
    /** @use HasFactory<WhatsAppCampaignFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_SENDING = 'sending';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'whatsapp_campaigns';

    /**
     * The page that sent this campaign.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * Message variants used for A/B testing.
     *
     * @return HasMany<WhatsAppCampaignVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(WhatsAppCampaignVariant::class, 'whatsapp_campaign_id');
    }

    /**
     * One row per contact the campaign was sent to.
     *
     * @return HasMany<WhatsAppCampaignRecipient, $this>
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(WhatsAppCampaignRecipient::class, 'whatsapp_campaign_id');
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
            'sent_at' => 'datetime',
            'scheduled_at' => 'datetime',
        ];
    }
}
