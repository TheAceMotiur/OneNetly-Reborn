<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A contact who asked a page to stop sending automated messages.
 *
 * @property int $id
 * @property int $profile_id
 * @property string $platform
 * @property string $contact
 * @property string|null $reason
 */
#[Fillable(['profile_id', 'platform', 'contact', 'reason'])]
class ContactOptOut extends Model
{
    /**
     * The page this record belongs to.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * Remember that a contact wants no more automated messages.
     */
    public static function record(Profile $profile, string $platform, string $contact, ?string $reason = null): self
    {
        return self::query()->updateOrCreate(
            [
                'profile_id' => $profile->id,
                'platform' => $platform,
                'contact' => $contact,
            ],
            ['reason' => $reason === null ? null : mb_substr($reason, 0, 255)],
        );
    }

    /**
     * Forget an opt-out after the contact asks to receive messages again.
     */
    public static function forget(Profile $profile, string $platform, string $contact): void
    {
        self::query()
            ->where('profile_id', $profile->id)
            ->where('platform', $platform)
            ->where('contact', $contact)
            ->delete();
    }

    /**
     * Determine whether automated messages are blocked for this contact.
     */
    public static function blocks(Profile $profile, string $platform, string $contact): bool
    {
        if (trim($contact) === '') {
            return false;
        }

        return self::query()
            ->where('profile_id', $profile->id)
            ->where('platform', $platform)
            ->where('contact', $contact)
            ->exists();
    }
}
