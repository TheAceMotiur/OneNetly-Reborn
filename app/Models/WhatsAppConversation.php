<?php

namespace App\Models;

use Database\Factories\WhatsAppConversationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $profile_id
 * @property string $channel
 * @property string|null $contact_handle
 * @property string $contact_phone
 * @property string|null $contact_name
 * @property string $status
 * @property string $priority
 * @property int|null $assigned_to
 * @property bool $is_archived
 * @property bool $is_pinned
 * @property int $unread_count
 * @property Carbon|null $last_message_at
 * @property Carbon|null $snoozed_until
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'profile_id', 'channel', 'contact_handle', 'contact_phone', 'contact_name', 'status',
    'priority', 'assigned_to', 'is_archived', 'is_pinned', 'unread_count',
    'last_message_at', 'snoozed_until',
])]
class WhatsAppConversation extends Model
{
    /** @use HasFactory<WhatsAppConversationFactory> */
    use HasFactory;

    public const STATUS_OPEN = 'open';

    public const STATUS_PENDING = 'pending';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUSES = [self::STATUS_OPEN, self::STATUS_PENDING, self::STATUS_RESOLVED];

    public const PRIORITY_LOW = 'low';

    public const PRIORITY_NORMAL = 'normal';

    public const PRIORITY_HIGH = 'high';

    public const PRIORITIES = [self::PRIORITY_LOW, self::PRIORITY_NORMAL, self::PRIORITY_HIGH];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'whatsapp_conversations';

    /**
     * The page that owns this conversation.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * The teammate handling this conversation.
     *
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Private notes left by teammates.
     *
     * @return HasMany<WhatsAppConversationNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(WhatsAppConversationNote::class, 'whatsapp_conversation_id')->latest('id');
    }

    /**
     * Labels applied to this conversation.
     *
     * @return BelongsToMany<WhatsAppTag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(
            WhatsAppTag::class,
            'whatsapp_conversation_tag',
            'whatsapp_conversation_id',
            'whatsapp_tag_id',
        )
            ->withTimestamps()
            ->orderBy('whatsapp_tags.name');
    }

    /**
     * The messages exchanged in this conversation.
     *
     * @return HasMany<WhatsAppMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(WhatsAppMessage::class, 'contact_phone', 'contact_phone')
            ->where('profile_id', $this->profile_id)
            ->where('channel', $this->channel);
    }

    /**
     * Keep the conversation row in step with the latest message.
     */
    public static function record(
        Profile $profile,
        string $phone,
        ?string $name = null,
        bool $inbound = false,
        string $channel = 'whatsapp',
    ): self {
        $conversation = $profile->whatsappConversations()->firstOrNew([
            'channel' => $channel,
            'contact_handle' => $phone,
        ]);

        $conversation->contact_phone = $phone;
        $conversation->last_message_at = now();

        if (filled($name) && blank($conversation->contact_name)) {
            $conversation->contact_name = $name;
        }

        if ($inbound) {
            $conversation->unread_count = (int) $conversation->unread_count + 1;
            $conversation->is_archived = false;

            if ($conversation->status === self::STATUS_RESOLVED) {
                $conversation->status = self::STATUS_OPEN;
            }
        }

        $conversation->save();

        return $conversation;
    }

    /**
     * Limit a query to conversations that still need attention.
     *
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_archived', false)
            ->where(function (Builder $query): void {
                $query->whereNull('snoozed_until')
                    ->orWhere('snoozed_until', '<=', now());
            });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => 'string',
            'is_archived' => 'boolean',
            'is_pinned' => 'boolean',
            'unread_count' => 'integer',
            'last_message_at' => 'datetime',
            'snoozed_until' => 'datetime',
        ];
    }
}
