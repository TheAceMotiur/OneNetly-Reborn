<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $email_sequence_id
 * @property int $subscriber_id
 * @property int $current_step
 * @property Carbon|null $next_send_at
 * @property Carbon|null $last_sent_at
 * @property string $status
 */
#[Fillable([
    'email_sequence_id', 'subscriber_id', 'current_step',
    'next_send_at', 'last_sent_at', 'status',
])]
class EmailSequenceEnrollment extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'email_sequence_enrollments';

    /**
     * The sequence being delivered.
     *
     * @return BelongsTo<EmailSequence, $this>
     */
    public function sequence(): BelongsTo
    {
        return $this->belongsTo(EmailSequence::class, 'email_sequence_id');
    }

    /**
     * The subscriber receiving the drip.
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
            'current_step' => 'integer',
            'next_send_at' => 'datetime',
            'last_sent_at' => 'datetime',
        ];
    }
}
