<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $email_sequence_id
 * @property int $position
 * @property int $delay_hours
 * @property string $subject
 * @property string $body
 */
#[Fillable(['email_sequence_id', 'position', 'delay_hours', 'subject', 'body'])]
class EmailSequenceStep extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'email_sequence_steps';

    /**
     * The sequence this step belongs to.
     *
     * @return BelongsTo<EmailSequence, $this>
     */
    public function sequence(): BelongsTo
    {
        return $this->belongsTo(EmailSequence::class, 'email_sequence_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'delay_hours' => 'integer',
        ];
    }
}
