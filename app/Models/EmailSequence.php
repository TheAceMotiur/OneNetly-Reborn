<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $profile_id
 * @property string $name
 * @property bool $is_active
 */
#[Fillable(['profile_id', 'name', 'is_active'])]
class EmailSequence extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'email_sequences';

    /**
     * The page that owns this sequence.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * The emails in the drip, in order.
     *
     * @return HasMany<EmailSequenceStep, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(EmailSequenceStep::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Subscribers currently going through the drip.
     *
     * @return HasMany<EmailSequenceEnrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(EmailSequenceEnrollment::class);
    }

    /**
     * The step after the given index.
     */
    public function stepAt(int $index): ?EmailSequenceStep
    {
        return $this->steps()->get()->values()->get($index);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
