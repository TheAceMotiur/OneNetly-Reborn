<?php

namespace App\Models;

use Database\Factories\WhatsAppFlowEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One node a flow run executed, with how long it took and what went wrong.
 *
 * @property int $id
 * @property int $profile_id
 * @property int $whatsapp_flow_id
 * @property int $whatsapp_flow_session_id
 * @property string|null $node_id
 * @property string $node_type
 * @property string $status
 * @property string|null $detail
 * @property array<string, mixed>|null $payload
 * @property int $duration_ms
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'profile_id', 'whatsapp_flow_id', 'whatsapp_flow_session_id', 'node_id',
    'node_type', 'status', 'detail', 'payload', 'duration_ms',
])]
class WhatsAppFlowEvent extends Model
{
    /** @use HasFactory<WhatsAppFlowEventFactory> */
    use HasFactory;

    public const STATUS_OK = 'ok';

    public const STATUS_FAILED = 'failed';

    public const STATUS_SKIPPED = 'skipped';

    public const STATUS_WAITING = 'waiting';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'whatsapp_flow_events';

    /**
     * The run this event belongs to.
     *
     * @return BelongsTo<WhatsAppFlowSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(WhatsAppFlowSession::class, 'whatsapp_flow_session_id');
    }

    /**
     * The flow this node came from.
     *
     * @return BelongsTo<WhatsAppFlow, $this>
     */
    public function flow(): BelongsTo
    {
        return $this->belongsTo(WhatsAppFlow::class, 'whatsapp_flow_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'duration_ms' => 'integer',
        ];
    }
}
