<?php

namespace App\Services;

use App\Enums\PurchaseStatus;
use App\Mail\PurchaseConfirmed;
use App\Models\Purchase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PurchaseActivator
{
    /**
     * Mark a pending purchase paid and start its billing period.
     *
     * @param  array<string, mixed>  $attributes  Provider references to store.
     */
    public function activate(Purchase $purchase, array $attributes = []): bool
    {
        if ($purchase->status === PurchaseStatus::Completed) {
            return false;
        }

        $purchase->loadMissing('plan');

        $purchase->fill($attributes);
        $purchase->status = PurchaseStatus::Completed;
        $purchase->payment_date = Carbon::now();
        $purchase->reminder_sent_at = null;

        if ($purchase->expires_at === null) {
            $days = $purchase->plan?->durationDaysFor($purchase->billing_cycle);

            if ($days !== null) {
                $purchase->expires_at = Carbon::now()->addDays($days);
            }
        }

        $purchase->save();

        $this->sendConfirmation($purchase);

        return true;
    }

    /**
     * Extend a subscription purchase by one more billing period.
     */
    public function renew(Purchase $purchase): bool
    {
        $purchase->loadMissing('plan');

        $days = $purchase->plan?->durationDaysFor($purchase->billing_cycle);

        if ($days === null) {
            return false;
        }

        $start = $purchase->expires_at !== null && $purchase->expires_at->isFuture()
            ? $purchase->expires_at
            : Carbon::now();

        $purchase->status = PurchaseStatus::Completed;
        $purchase->payment_date = Carbon::now();
        $purchase->expires_at = $start->addDays($days);
        $purchase->reminder_sent_at = null;
        $purchase->save();

        $this->sendConfirmation($purchase);

        return true;
    }

    /** Email the buyer that the plan is now active. */
    private function sendConfirmation(Purchase $purchase): void
    {
        try {
            $purchase->loadMissing('user');

            Mail::to($purchase->user->email)->send(new PurchaseConfirmed($purchase));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
