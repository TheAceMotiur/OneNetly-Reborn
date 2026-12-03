<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The outcome of one number inside an SMS campaign.
 *
 * @property int $id
 * @property int $sms_campaign_id
 * @property int|null $sms_message_id
 * @property string $recipient
 * @property string|null $name
 * @property string $status
 * @property string|null $error
 * @property Carbon|null $sent_at
 */
#[Fillable(['sms_campaign_id', 'sms_message_id', 'recipient', 'name', 'status', 'error', 'sent_at'])]
class SmsCampaignRecipient extends Model
{
    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    public const STATUS_SKIPPED = 'skipped';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'sms_campaign_recipients';

    /**
     * The campaign this row belongs to.
     *
     * @return BelongsTo<SmsCampaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(SmsCampaign::class, 'sms_campaign_id');
    }

    /**
     * The gateway message that carried this row, when one was sent.
     *
     * @return BelongsTo<SmsMessage, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(SmsMessage::class, 'sms_message_id');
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
