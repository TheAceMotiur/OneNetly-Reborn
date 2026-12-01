<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $email_campaign_id
 * @property int $subscriber_id
 * @property string $type
 * @property string|null $variant
 * @property string|null $url
 * @property Carbon|null $created_at
 */
#[Fillable(['email_campaign_id', 'subscriber_id', 'type', 'variant', 'url', 'created_at'])]
class EmailCampaignEvent extends Model
{
    public const TYPE_OPEN = 'open';

    public const TYPE_CLICK = 'click';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'email_campaign_events';

    /**
     * Events only carry a creation timestamp.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The campaign the event belongs to.
     *
     * @return BelongsTo<EmailCampaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(EmailCampaign::class, 'email_campaign_id');
    }

    /**
     * The subscriber who opened or clicked.
     *
     * @return BelongsTo<Subscriber, $this>
     */
    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
