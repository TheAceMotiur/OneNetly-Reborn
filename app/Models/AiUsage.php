<?php

namespace App\Models;

use Database\Factories\AiUsageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $feature
 * @property string $provider
 * @property string $model
 * @property string $status
 * @property int $input_tokens
 * @property int $output_tokens
 * @property float $cost_usd
 * @property int $latency_ms
 * @property bool $cached
 * @property Carbon|null $accepted_at
 * @property string|null $error
 * @property string|null $prompt_excerpt
 * @property string|null $output_excerpt
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'user_id', 'feature', 'provider', 'model', 'status', 'input_tokens',
    'output_tokens', 'cost_usd', 'latency_ms', 'cached', 'accepted_at',
    'error', 'prompt_excerpt', 'output_excerpt',
])]
class AiUsage extends Model
{
    /** @use HasFactory<AiUsageFactory> */
    use HasFactory;

    public const STATUS_OK = 'ok';

    public const STATUS_FAILED = 'failed';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'ai_usage';

    /**
     * The account that made the request.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Determine whether the customer kept the generated text.
     */
    public function wasAccepted(): bool
    {
        return $this->accepted_at !== null;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'cost_usd' => 'float',
            'latency_ms' => 'integer',
            'cached' => 'boolean',
            'accepted_at' => 'datetime',
        ];
    }
}
