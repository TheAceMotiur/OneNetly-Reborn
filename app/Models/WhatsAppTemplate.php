<?php

namespace App\Models;

use Database\Factories\WhatsAppTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $profile_id
 * @property string $name
 * @property string $category
 * @property string $language
 * @property string|null $header
 * @property string $body
 * @property string|null $footer
 * @property array<int, string>|null $buttons
 * @property string $status
 */
#[Fillable(['profile_id', 'name', 'category', 'language', 'header', 'body', 'footer', 'buttons', 'status'])]
class WhatsAppTemplate extends Model
{
    /** @use HasFactory<WhatsAppTemplateFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'whatsapp_templates';

    /**
     * The page this template belongs to.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'buttons' => 'array',
        ];
    }
}
