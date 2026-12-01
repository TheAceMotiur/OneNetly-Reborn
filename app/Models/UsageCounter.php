<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $metric
 * @property string $period
 * @property int $quantity
 * @property int $cost_micros
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class UsageCounter extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'metric',
        'period',
        'quantity',
        'cost_micros',
    ];

    /**
     * The account this counter belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'cost_micros' => 'integer',
        ];
    }
}
