<?php

namespace App\Models;

use Database\Factories\WhatsAppDealFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $profile_id
 * @property string $title
 * @property string|null $contact_phone
 * @property string|null $contact_name
 * @property string $value
 * @property string $currency
 * @property string $stage
 * @property int|null $owner_id
 * @property string|null $notes
 * @property Carbon|null $closed_at
 */
#[Fillable([
    'profile_id', 'title', 'contact_phone', 'contact_name', 'value', 'currency',
    'stage', 'owner_id', 'notes', 'closed_at',
])]
class WhatsAppDeal extends Model
{
    /** @use HasFactory<WhatsAppDealFactory> */
    use HasFactory;

    public const STAGES = ['new', 'qualified', 'proposal', 'won', 'lost'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'whatsapp_deals';

    /**
     * The page this deal belongs to.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * The teammate responsible for closing the deal.
     *
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Follow-up tasks for this deal.
     *
     * @return HasMany<WhatsAppDealTask, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(WhatsAppDealTask::class, 'whatsapp_deal_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'closed_at' => 'datetime',
        ];
    }
}
