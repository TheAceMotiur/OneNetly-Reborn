<?php

namespace App\Support\Automations;

use App\Models\Profile;
use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Keeps conversational auto-replies inside the page's business hours.
 *
 * Handles windows that cross midnight (22:00 to 08:00) and uses the page's own
 * timezone, so a Doha restaurant is quiet at 23:00 local time.
 */
class QuietHours
{
    /**
     * Determine whether the page is currently inside its quiet window.
     */
    public function isQuiet(Profile $profile, ?DateTimeInterface $at = null): bool
    {
        if (! $profile->automation_quiet_hours_enabled) {
            return false;
        }

        $start = $this->toMinutes($profile->automation_quiet_start);
        $end = $this->toMinutes($profile->automation_quiet_end);

        if ($start === null || $end === null || $start === $end) {
            return false;
        }

        $local = ($at === null ? now() : Carbon::instance($at))
            ->setTimezone($profile->timezone ?: (string) config('app.timezone'));

        $minutes = $local->hour * 60 + $local->minute;

        return $start < $end
            ? $minutes >= $start && $minutes < $end
            : $minutes >= $start || $minutes < $end;
    }

    /**
     * Convert an "HH:MM" value to minutes from midnight.
     */
    private function toMinutes(?string $value): ?int
    {
        if (! is_string($value) || preg_match('/^(\d{2}):(\d{2})$/', $value, $matches) !== 1) {
            return null;
        }

        $hours = (int) $matches[1];
        $minutes = (int) $matches[2];

        if ($hours > 23 || $minutes > 59) {
            return null;
        }

        return $hours * 60 + $minutes;
    }
}
