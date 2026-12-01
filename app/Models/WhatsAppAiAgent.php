<?php

namespace App\Models;

use Database\Factories\WhatsAppAiAgentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $profile_id
 * @property string $name
 * @property string $tone
 * @property string|null $persona
 * @property string|null $instructions
 * @property bool $knowledge_enabled
 * @property bool $auto_reply
 * @property string|null $handoff_keywords
 * @property int $max_replies_per_conversation
 */
#[Fillable([
    'profile_id', 'name', 'tone', 'persona', 'instructions',
    'knowledge_enabled', 'auto_reply', 'handoff_keywords', 'max_replies_per_conversation',
])]
class WhatsAppAiAgent extends Model
{
    /** @use HasFactory<WhatsAppAiAgentFactory> */
    use HasFactory;

    public const TONES = ['friendly', 'professional', 'concise', 'warm'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'whatsapp_ai_agents';

    /**
     * The page this agent replies for.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * Load the agent for a page, creating the defaults on first use.
     */
    public static function for(Profile $profile): self
    {
        return self::query()->firstOrCreate(
            ['profile_id' => $profile->id],
            [
                'name' => 'Assistant',
                'tone' => 'friendly',
                'knowledge_enabled' => true,
                'auto_reply' => true,
            ],
        );
    }

    /**
     * Determine whether a message should be handed to a human instead of answered.
     */
    public function shouldHandOff(string $body): bool
    {
        $message = mb_strtolower($body);

        foreach (explode(',', (string) $this->handoff_keywords) as $keyword) {
            $keyword = mb_strtolower(trim($keyword));

            if ($keyword !== '' && str_contains($message, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * How many replies one conversation may receive per day, or 0 for no cap.
     */
    public function conversationCap(): int
    {
        return max(0, (int) $this->max_replies_per_conversation);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'knowledge_enabled' => 'boolean',
            'auto_reply' => 'boolean',
            'max_replies_per_conversation' => 'integer',
        ];
    }
}
