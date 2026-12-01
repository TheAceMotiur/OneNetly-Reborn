<?php

namespace App\Services;

use App\Mail\SubscriberBroadcast;
use App\Models\AutomationActivity;
use App\Models\EmailSequenceEnrollment;
use App\Models\EmailSequenceStep;
use App\Models\Subscriber;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EmailSequenceRunner
{
    public function __construct(private readonly EmailDelivery $delivery) {}

    /**
     * Send every drip email that is due now.
     */
    public function run(): int
    {
        $due = EmailSequenceEnrollment::query()
            ->with(['sequence', 'subscriber'])
            ->where('status', EmailSequenceEnrollment::STATUS_ACTIVE)
            ->whereNotNull('next_send_at')
            ->where('next_send_at', '<=', now())
            ->orderBy('next_send_at')
            ->limit(50)
            ->get();

        $sent = 0;

        foreach ($due as $enrollment) {
            $subscriber = $enrollment->subscriber;

            if ($subscriber === null || ! $subscriber->isDeliverable()) {
                $enrollment->update(['status' => EmailSequenceEnrollment::STATUS_CANCELLED]);

                continue;
            }

            $step = $enrollment->sequence?->stepAt($enrollment->current_step);

            if ($step === null) {
                $enrollment->update([
                    'status' => EmailSequenceEnrollment::STATUS_COMPLETED,
                    'next_send_at' => null,
                ]);

                continue;
            }

            if ($this->sendStep($enrollment, $subscriber, $step)) {
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * Send one step and schedule the next one.
     */
    private function sendStep(
        EmailSequenceEnrollment $enrollment,
        Subscriber $subscriber,
        EmailSequenceStep $step,
    ): bool {
        $profile = $subscriber->profile;
        $sequence = $enrollment->sequence;

        try {
            Mail::to($subscriber->email)->send(new SubscriberBroadcast(
                $profile,
                $step->subject,
                $step->body,
                route('subscribers.unsubscribe', $subscriber->token),
                (string) ($profile->user->email_footer ?? ''),
            ));

            $this->delivery->succeeded($subscriber);
        } catch (Throwable $exception) {
            report($exception);

            $this->delivery->failed($subscriber, $exception);

            if (! $subscriber->refresh()->isDeliverable()) {
                $enrollment->update(['status' => EmailSequenceEnrollment::STATUS_CANCELLED]);

                return false;
            }

            $enrollment->update(['next_send_at' => now()->addHours(6)]);

            return false;
        }

        $this->log($profile, $sequence->name, $subscriber, $step);

        $nextIndex = $enrollment->current_step + 1;
        $next = $sequence->stepAt($nextIndex);

        $enrollment->update([
            'current_step' => $nextIndex,
            'last_sent_at' => now(),
            'next_send_at' => $next !== null ? now()->addHours($next->delay_hours) : null,
            'status' => $next !== null
                ? EmailSequenceEnrollment::STATUS_ACTIVE
                : EmailSequenceEnrollment::STATUS_COMPLETED,
        ]);

        return true;
    }

    /**
     * Record the drip step in the automation activity feed.
     */
    private function log(mixed $profile, string $sequence, Subscriber $subscriber, EmailSequenceStep $step): void
    {
        $profile->automationActivities()->create([
            'tool' => 'email',
            'automation_key' => 'sequence',
            'rule_name' => $sequence,
            'trigger' => 'drip_step',
            'contact' => $subscriber->email,
            'contact_name' => null,
            'status' => AutomationActivity::STATUS_SENT,
            'detail' => 'Sent "'.$step->subject.'".',
        ]);
    }
}
