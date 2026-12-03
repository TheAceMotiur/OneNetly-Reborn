<?php

namespace App\Models;

use Database\Factories\WhatsAppTagFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property int $profile_id
 * @property string $name
 * @property string|null $color
 */
#[Fillable(['profile_id', 'name', 'color'])]
class WhatsAppTag extends Model
{
    /** @use HasFactory<WhatsAppTagFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'whatsapp_tags';

    /**
     * The page this label belongs to.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * Conversations carrying this label.
     *
     * @return BelongsToMany<WhatsAppConversation, $this>
     */
    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(
            WhatsAppConversation::class,
            'whatsapp_conversation_tag',
            'whatsapp_tag_id',
            'whatsapp_conversation_id',
        );
    }
}
