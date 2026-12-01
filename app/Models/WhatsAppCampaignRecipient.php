<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $whatsapp_campaign_id
 * @property string $contact_phone
 * @property string|null $contact_name
 * @property string $status
 * @property int|null $whatsapp_message_id
 * @property string|null $error
 * @property Carbon|null $sent_at
 */
#[Fillable([
    'whatsapp_campaign_id', 'contact_phone', 'contact_name', 'variant_label', 'status',
    'whatsapp_message_id', 'error', 'sent_at',
])]
class WhatsAppCampaignRecipient extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_SENT = 'sent';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_READ = 'read';

    public const STATUS_FAILED = 'failed';

    public const STATUS_SKIPPED = 'skipped';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'whatsapp_campaign_recipients';

    /**
     * The campaign this recipient belongs to.
     *
     * @return BelongsTo<WhatsAppCampaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(WhatsAppCampaign::class, 'whatsapp_campaign_id');
    }

    /**
     * The message that was sent to this recipient.
     *
     * @return BelongsTo<WhatsAppMessage, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(WhatsAppMessage::class, 'whatsapp_message_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }
}
