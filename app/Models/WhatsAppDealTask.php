<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $whatsapp_deal_id
 * @property int|null $user_id
 * @property string $title
 * @property Carbon|null $due_at
 * @property Carbon|null $completed_at
 */
#[Fillable(['whatsapp_deal_id', 'user_id', 'title', 'due_at', 'completed_at'])]
class WhatsAppDealTask extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'whatsapp_deal_tasks';

    /**
     * The deal this task belongs to.
     *
     * @return BelongsTo<WhatsAppDeal, $this>
     */
    public function deal(): BelongsTo
    {
        return $this->belongsTo(WhatsAppDeal::class, 'whatsapp_deal_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
