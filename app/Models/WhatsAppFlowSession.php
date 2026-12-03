<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $whatsapp_flow_id
 * @property int $profile_id
 * @property string $contact_phone
 * @property int $current_step
 * @property string|null $current_node
 * @property string $status
 * @property array<string, mixed>|null $context
 * @property string|null $last_error
 * @property Carbon|null $next_run_at
 */
#[Fillable([
    'whatsapp_flow_id', 'profile_id', 'contact_phone', 'current_step', 'current_node',
    'status', 'context', 'last_error', 'next_run_at',
])]
class WhatsAppFlowSession extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    public const STATUS_STOPPED = 'stopped';

    public const STATUS_WAITING = 'waiting';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'whatsapp_flow_sessions';

    /**
     * The flow this session belongs to.
     *
     * @return BelongsTo<WhatsAppFlow, $this>
     */
    public function flow(): BelongsTo
    {
        return $this->belongsTo(WhatsAppFlow::class, 'whatsapp_flow_id');
    }

    /**
     * Every node this run executed, newest first.
     *
     * @return HasMany<WhatsAppFlowEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(WhatsAppFlowEvent::class, 'whatsapp_flow_session_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'context' => 'array',
            'next_run_at' => 'datetime',
            'current_step' => 'integer',
        ];
    }
}
