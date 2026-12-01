<?php

namespace App\Services;

use App\Models\EmailSequenceEnrollment;
use App\Models\Subscriber;
use Illuminate\Support\Str;
use Throwable;

class EmailDelivery
{
    /**
     * Record a failed delivery and suppress the address after repeated failures.
     */
    public function failed(Subscriber $subscriber, Throwable $exception): void
    {
        $failures = $subscriber->delivery_failures + 1;

        $subscriber->forceFill([
            'delivery_failures' => $failures,
            'bounce_reason' => Str::limit($exception->getMessage(), 255, ''),
        ]);

        if ($failures >= Subscriber::BOUNCE_THRESHOLD) {
            $subscriber->forceFill([
                'status' => Subscriber::STATUS_BOUNCED,
                'bounced_at' => now(),
            ]);
        }

        $subscriber->save();

        if ($failures >= Subscriber::BOUNCE_THRESHOLD) {
            $subscriber->sequenceEnrollments()
                ->where('status', EmailSequenceEnrollment::STATUS_ACTIVE)
                ->update(['status' => EmailSequenceEnrollment::STATUS_CANCELLED]);
        }
    }

    /**
     * Clear the failure counter once an address accepts mail again.
     */
    public function succeeded(Subscriber $subscriber): void
    {
        if ($subscriber->delivery_failures === 0 && $subscriber->bounce_reason === null) {
            return;
        }

        $subscriber->forceFill([
            'delivery_failures' => 0,
            'bounce_reason' => null,
        ])->save();
    }
}
