<?php

namespace App\Models;

use Database\Factories\WhatsAppFlowFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $profile_id
 * @property string $name
 * @property string $trigger_keyword
 * @property string|null $description
 * @property array<int, array<string, mixed>> $steps
 * @property bool $is_active
 */
#[Fillable(['profile_id', 'name', 'trigger_keyword', 'description', 'steps', 'is_active'])]
class WhatsAppFlow extends Model
{
    /** @use HasFactory<WhatsAppFlowFactory> */
    use HasFactory;

    public const STEP_MESSAGE = 'message';

    public const STEP_DELAY = 'delay';

    public const STEP_TAG = 'tag';

    public const STEP_BUTTON = 'button';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'whatsapp_flows';

    /**
     * The page this flow belongs to.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * Contacts travelling through this flow.
     *
     * @return HasMany<WhatsAppFlowSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(WhatsAppFlowSession::class, 'whatsapp_flow_id');
    }

    /**
     * Determine whether an inbound message starts this flow.
     */
    public function matches(string $body): bool
    {
        if (! $this->is_active || trim($this->trigger_keyword) === '') {
            return false;
        }

        $keywords = array_filter(array_map(
            fn (string $keyword): string => mb_strtolower(trim($keyword)),
            explode(',', $this->trigger_keyword),
        ));

        $message = mb_strtolower(trim($body));

        foreach ($keywords as $keyword) {
            if ($keyword !== '' && str_contains($message, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'steps' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
