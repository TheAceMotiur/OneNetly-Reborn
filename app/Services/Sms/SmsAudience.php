<?php

namespace App\Services\Sms;

use App\Models\ContactOptOut;
use App\Models\Profile;
use App\Models\SmsCampaign;
use App\Models\SmsContact;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;

/**
 * Builds the groups of phone contacts an SMS campaign can target.
 *
 * Consent is checked at send time, so a contact who opts out after a campaign
 * is built is skipped rather than texted.
 */
class SmsAudience
{
    public const IMPORT_LIMIT = 5000;

    /**
     * Contacts belonging to one audience, before consent filtering.
     *
     * @return Builder<SmsContact>
     */
    public function query(Profile $profile, string $audience = SmsCampaign::AUDIENCE_ALL, ?string $segment = null): Builder
    {
        $query = SmsContact::query()->where('profile_id', $profile->id);

        if ($audience === SmsCampaign::AUDIENCE_TAG) {
            $query->whereJsonContains('tags', mb_strtolower(trim((string) $segment)));
        } elseif ($audience === SmsCampaign::AUDIENCE_SOURCE) {
            $query->where('source', trim((string) $segment));
        }

        return $query;
    }

    /**
     * Counts and a short sample for the audience preview.
     *
     * @return array{
     *     total: int,
     *     opted_in: int,
     *     reachable: int,
     *     blocked: int,
     *     sample: list<array{name: string|null, phone: string}>,
     *     tags: list<string>,
     *     sources: list<string>
     * }
     */
    public function preview(Profile $profile, string $audience = SmsCampaign::AUDIENCE_ALL, ?string $segment = null): array
    {
        $contacts = $this->query($profile, $audience, $segment)
            ->get(['id', 'phone', 'name', 'opted_in']);

        $blocked = ContactOptOut::query()
            ->where('profile_id', $profile->id)
            ->where('platform', 'sms')
            ->pluck('contact')
            ->flip();

        $blockedCount = $contacts->filter(fn (SmsContact $contact): bool => $blocked->has($contact->phone))->count();

        $reachable = $contacts->filter(
            fn (SmsContact $contact): bool => $contact->opted_in && ! $blocked->has($contact->phone),
        );

        return [
            'total' => $contacts->count(),
            'opted_in' => $contacts->where('opted_in', true)->count(),
            'reachable' => $reachable->count(),
            'blocked' => $blockedCount,
            'sample' => $reachable->take(8)->map(fn (SmsContact $contact): array => [
                'name' => $contact->name,
                'phone' => $contact->phone,
            ])->values()->all(),
            'tags' => $this->segments($profile)['tags'],
            'sources' => $this->segments($profile)['sources'],
        ];
    }

    /**
     * Every tag and source this page can filter by.
     *
     * @return array{tags: list<string>, sources: list<string>}
     */
    public function segments(Profile $profile): array
    {
        $tags = SmsContact::query()
            ->where('profile_id', $profile->id)
            ->pluck('tags')
            ->flatten()
            ->filter(fn (mixed $tag): bool => is_string($tag) && $tag !== '')
            ->unique()
            ->sort()
            ->values()
            ->all();

        $sources = SmsContact::query()
            ->where('profile_id', $profile->id)
            ->distinct()
            ->orderBy('source')
            ->pluck('source')
            ->all();

        return ['tags' => $tags, 'sources' => $sources];
    }

    /**
     * Import a CSV of phone numbers, merging duplicates instead of failing.
     *
     * @return array{created: int, updated: int, skipped: int, invalid: int}
     */
    public function importCsv(Profile $profile, UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'rb');

        if ($handle === false) {
            return ['created' => 0, 'updated' => 0, 'skipped' => 0, 'invalid' => 0];
        }

        $first = fgetcsv($handle, 0, ',', '"', '\\');

        if ($first === false) {
            fclose($handle);

            return ['created' => 0, 'updated' => 0, 'skipped' => 0, 'invalid' => 0];
        }

        if (count($first) === 1 && str_contains((string) $first[0], ';')) {
            rewind($handle);
            $first = fgetcsv($handle, 0, ';', '"', '\\') ?: [];
            $delimiter = ';';
        } else {
            $delimiter = ',';
        }

        $map = $this->columnMap($first);
        $rows = [];

        if ($map === null) {
            // The file has no header row, so the first line is already data.
            $map = ['phone' => 0];
            $rows[] = $first;
        }

        $stats = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'invalid' => 0];
        $seen = [];

        while (($row = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
            if ($stats['created'] + $stats['updated'] >= self::IMPORT_LIMIT) {
                break;
            }

            if ($row === [null] || $row === []) {
                continue;
            }

            $rows[] = $row;

            if (count($rows) > self::IMPORT_LIMIT + 1) {
                break;
            }
        }

        fclose($handle);

        foreach ($rows as $row) {
            $stored = $this->storeRow($profile, $row, $map, $seen);

            if ($stored !== null) {
                $stats[$stored]++;
            } else {
                $stats['invalid']++;
            }
        }

        return $stats;
    }

    /**
     * Add order and reservation phones as transactional-only contacts.
     *
     * These numbers are not marketing consent, so they start opted out and
     * only receive campaign texts after the owner turns consent on.
     *
     * @return array{created: int, updated: int}
     */
    public function syncFromOrdersAndBookings(Profile $profile): array
    {
        $rows = [];

        foreach ($profile->orders()->get(['customer_phone']) as $order) {
            $rows[] = ['phone' => $order->customer_phone, 'source' => SmsContact::SOURCE_ORDER];
        }

        foreach ($profile->reservations()->get(['phone', 'name']) as $reservation) {
            $rows[] = [
                'phone' => $reservation->phone,
                'name' => $reservation->name,
                'source' => SmsContact::SOURCE_BOOKING,
            ];
        }

        $created = 0;
        $updated = 0;

        foreach ($rows as $row) {
            $phone = SmsContact::normalisePhone($row['phone'] ?? null);

            if ($phone === '') {
                continue;
            }

            $contact = SmsContact::query()->firstOrNew([
                'profile_id' => $profile->id,
                'phone' => $phone,
            ]);

            if ($contact->exists) {
                $updated++;
                $contact->save();

                continue;
            }

            $contact->fill([
                'name' => $row['name'] ?? null,
                'source' => $row['source'],
                'opted_in' => false,
                'tags' => [],
            ])->save();

            $created++;
        }

        return ['created' => $created, 'updated' => $updated];
    }

    /**
     * Store one CSV record, or return null when the phone is unusable.
     *
     * @param  array<int, string|null>  $row
     * @param  array<string, int>  $map
     * @param  array<string, bool>  $seen
     */
    private function storeRow(Profile $profile, array $row, array $map, array &$seen): ?string
    {
        $phone = SmsContact::normalisePhone($row[$map['phone']] ?? null);

        if ($phone === '') {
            return null;
        }

        if (isset($seen[$phone])) {
            return 'skipped';
        }

        $seen[$phone] = true;

        $name = isset($map['name']) ? trim((string) ($row[$map['name']] ?? '')) : '';
        $tags = SmsContact::normaliseTags(isset($map['tags']) ? ($row[$map['tags']] ?? null) : null);
        $hasConsentColumn = array_key_exists('opt_in', $map);
        $optedIn = ! $hasConsentColumn || $this->truthy($row[$map['opt_in']] ?? null);

        $contact = SmsContact::query()->firstOrNew([
            'profile_id' => $profile->id,
            'phone' => $phone,
        ]);

        $exists = $contact->exists;

        $contact->fill([
            'name' => $name !== '' ? mb_substr($name, 0, 80) : $contact->name,
            'tags' => array_values(array_unique([...(array) ($contact->tags ?? []), ...$tags])),
            'source' => $exists ? $contact->source : SmsContact::SOURCE_CSV,
            'opted_in' => $hasConsentColumn ? $optedIn : ($exists ? $contact->opted_in : true),
        ])->save();

        return $exists ? 'updated' : 'created';
    }

    /**
     * Find the phone, name, tag and consent columns in the header row.
     *
     * @param  array<int, string|null>  $header
     * @return array<string, int>|null
     */
    private function columnMap(array $header): ?array
    {
        $aliases = [
            'phone' => ['phone', 'phone_number', 'phone number', 'mobile', 'number', 'telephone', 'whatsapp'],
            'name' => ['name', 'full_name', 'full name', 'first_name', 'first name', 'customer'],
            'tags' => ['tags', 'tag', 'labels', 'groups'],
            'opt_in' => ['opt_in', 'opt in', 'opted_in', 'opted in', 'consent', 'subscribed'],
        ];

        $map = [];

        foreach ($header as $index => $value) {
            $column = mb_strtolower(trim((string) $value));

            foreach ($aliases as $key => $names) {
                if (! isset($map[$key]) && in_array($column, $names, true)) {
                    $map[$key] = $index;
                }
            }
        }

        return isset($map['phone']) ? $map : null;
    }

    /**
     * Read the ways a spreadsheet says yes.
     */
    private function truthy(?string $value): bool
    {
        return ! in_array(mb_strtolower(trim((string) $value)), [
            '', '0', 'false', 'no', 'off', 'opted_out', 'opted out', 'unsubscribed',
        ], true);
    }
}
