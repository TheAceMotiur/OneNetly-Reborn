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
 * @property array<int, string>|null $scopes
 * @property Carbon|null $last_used_at
 */
#[Fillable(['profile_id', 'name', 'token_hash', 'scopes', 'last_used_at'])]
class WhatsAppApiKey extends Model
{
    use HasFactory;

    public const SCOPE_CONTACTS_READ = 'contacts.read';

    public const SCOPE_MESSAGES_SEND = 'messages.send';

    public const SCOPE_CAMPAIGNS_READ = 'campaigns.read';

    public const SCOPE_CAMPAIGNS_WRITE = 'campaigns.write';

    public const SCOPE_DEALS_READ = 'deals.read';

    /**
     * Every permission a key can be granted.
     *
     * @var list<string>
     */
    public const SCOPES = [
        self::SCOPE_CONTACTS_READ,
        self::SCOPE_MESSAGES_SEND,
        self::SCOPE_CAMPAIGNS_READ,
        self::SCOPE_CAMPAIGNS_WRITE,
        self::SCOPE_DEALS_READ,
    ];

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
     * @param  array<int, string>|null  $scopes
     * @return array{key: self, token: string}
     */
    public static function issue(Profile $profile, string $name, ?array $scopes = null): array
    {
        $token = 'wa_'.Str::random(48);

        $granted = array_values(array_intersect($scopes ?? self::SCOPES, self::SCOPES));

        $key = $profile->whatsappApiKeys()->create([
            'name' => $name,
            'token_hash' => hash('sha256', $token),
            'scopes' => $granted === [] ? self::SCOPES : $granted,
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
     * Determine whether the key may call an endpoint that needs this scope.
     */
    public function hasScope(string $scope): bool
    {
        if ($this->scopes === null) {
            return true;
        }

        return in_array($scope, $this->scopes, true);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scopes' => 'array',
            'last_used_at' => 'datetime',
        ];
    }
}
