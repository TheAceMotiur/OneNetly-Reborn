<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $profile_id
 * @property string $name
 * @property string $token_hash
 * @property Carbon|null $last_used_at
 */
#[Fillable(['profile_id', 'name', 'token_hash', 'last_used_at'])]
class WhatsAppApiKey extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'whatsapp_api_keys';

    /**
     * The page this key belongs to.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * Create a key and return the plain token once.
     *
     * @return array{key: self, token: string}
     */
    public static function issue(Profile $profile, string $name): array
    {
        $token = 'wa_'.Str::random(48);

        $key = $profile->whatsappApiKeys()->create([
            'name' => $name,
            'token_hash' => hash('sha256', $token),
        ]);

        return ['key' => $key, 'token' => $token];
    }

    /**
     * Resolve a plain token to its key row.
     */
    public static function findByToken(string $token): ?self
    {
        if (! str_starts_with($token, 'wa_')) {
            return null;
        }

        return self::query()->where('token_hash', hash('sha256', $token))->first();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
        ];
    }
}
