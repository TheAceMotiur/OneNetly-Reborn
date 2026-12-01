<?php

namespace App\Models;

use Database\Factories\WhatsAppSavedReplyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $profile_id
 * @property string $title
 * @property string $body
 */
#[Fillable(['profile_id', 'title', 'body'])]
class WhatsAppSavedReply extends Model
{
    /** @use HasFactory<WhatsAppSavedReplyFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'whatsapp_saved_replies';

    /**
     * The page this snippet belongs to.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }
}
