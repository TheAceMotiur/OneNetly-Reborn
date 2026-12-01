<?php

namespace App\Services;

use App\Models\EmailSequence;
use App\Models\EmailSequenceEnrollment;
use App\Models\Subscriber;

class EmailSequenceEnroller
{
    /**
     * Put one subscriber into every active sequence that has steps.
     */
    public function enroll(Subscriber $subscriber): void
    {
        if (! $subscriber->isDeliverable()) {
            return;
        }

        EmailSequence::query()
            ->where('profile_id', $subscriber->profile_id)
            ->where('is_active', true)
            ->with('steps')
            ->get()
            ->each(function (EmailSequence $sequence) use ($subscriber): void {
                $first = $sequence->steps->first();

                if ($first === null) {
                    return;
                }

                EmailSequenceEnrollment::query()->firstOrCreate(
                    [
                        'email_sequence_id' => $sequence->id,
                        'subscriber_id' => $subscriber->id,
                    ],
                    [
                        'current_step' => 0,
                        'next_send_at' => now()->addHours($first->delay_hours),
                        'status' => EmailSequenceEnrollment::STATUS_ACTIVE,
                    ],
                );
            });
    }

    /**
     * Enrol the current audience when a sequence is created or activated.
     */
    public function enrollAll(EmailSequence $sequence): int
    {
        $first = $sequence->steps()->get()->first();

        if ($first === null) {
            return 0;
        }

        $enrolled = 0;

        $sequence->profile->subscribers()
            ->deliverable()
            ->orderBy('id')
            ->chunkById(200, function ($subscribers) use ($sequence, $first, &$enrolled): void {
                foreach ($subscribers as $subscriber) {
                    $enrollment = EmailSequenceEnrollment::query()->firstOrCreate(
                        [
                            'email_sequence_id' => $sequence->id,
                            'subscriber_id' => $subscriber->id,
                        ],
                        [
                            'current_step' => 0,
                            'next_send_at' => now()->addHours($first->delay_hours),
                            'status' => EmailSequenceEnrollment::STATUS_ACTIVE,
                        ],
                    );

                    if ($enrollment->wasRecentlyCreated) {
                        $enrolled++;
                    }
                }
            });

        return $enrolled;
    }
}
