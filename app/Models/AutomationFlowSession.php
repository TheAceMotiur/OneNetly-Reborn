<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Remembers where a contact is inside a multi-step flow.
 *
 * @property int $id
 * @property int $profile_id
 * @property int $flow_id
 * @property string $platform
 * @property string $contact
 * @property int $step_index
 * @property Carbon|null $expires_at
 */
#[Fillable(['profile_id', 'flow_id', 'platform', 'contact', 'step_index', 'expires_at'])]
class AutomationFlowSession extends Model
{
    /**
     * The flow this conversation belongs to.
     *
     * @return BelongsTo<AutomationFlow, $this>
     */
    public function flow(): BelongsTo
    {
        return $this->belongsTo(AutomationFlow::class, 'flow_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'step_index' => 'integer',
            'expires_at' => 'datetime',
        ];
    }
}
