<?php

namespace App\Models;

use App\Enums\PurchaseStatus;
use Database\Factories\PurchaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $plan_id
 * @property int|null $coupon_id
 * @property string|null $paypal_transaction_id
 * @property string|null $payment_provider
 * @property string|null $provider_reference
 * @property string|null $provider_subscription_id
 * @property PurchaseStatus $status
 * @property float $amount
 * @property float|null $list_amount
 * @property float $discount_amount
 * @property string $billing_cycle
 * @property bool $is_trial
 * @property string $currency
 * @property string|null $payer_email
 * @property Carbon|null $payment_date
 * @property Carbon|null $expires_at
 * @property Carbon|null $reminder_sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Purchase extends Model
{
    /** @use HasFactory<PurchaseFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'plan_id',
        'coupon_id',
        'paypal_transaction_id',
        'payment_provider',
        'provider_reference',
        'provider_subscription_id',
        'status',
        'amount',
        'list_amount',
        'discount_amount',
        'billing_cycle',
        'is_trial',
        'currency',
        'payer_email',
        'payment_date',
        'expires_at',
    ];

    /**
     * The account that made the purchase.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The plan that was purchased.
     *
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * The coupon that discounted this purchase, if any.
     *
     * @return BelongsTo<PlanCoupon, $this>
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(PlanCoupon::class, 'coupon_id');
    }

    /** The checkout the buyer used, for display. */
    public function providerLabel(): string
    {
        return match ($this->payment_provider) {
            'stripe' => 'Stripe',
            'paddle' => 'Paddle',
            'square' => 'Square',
            'paypal' => 'PayPal',
            default => '—',
        };
    }

    /** Get the formatted amount for display. */
    public function displayAmount(): string
    {
        return number_format($this->amount, 2).' '.$this->currency;
    }

    /** Get the status label for display. */
    public function statusDisplay(): string
    {
        return $this->status->label();
    }

    /** Get the status colour classes for display. */
    public function statusClass(): string
    {
        return $this->status->colorClass();
    }

    /** Determine whether the paid access has run out. */
    public function isExpired(): bool
    {
        return $this->status === PurchaseStatus::Completed
            && $this->expires_at !== null
            && $this->expires_at->isPast();
    }

    /** Determine whether this purchase currently grants its plan. */
    public function isActive(): bool
    {
        return $this->status === PurchaseStatus::Completed && ! $this->isExpired();
    }

    /** Describe the billing period this purchase covers. */
    public function cycleLabel(): string
    {
        if ($this->is_trial) {
            return __('Free trial');
        }

        return $this->billing_cycle === 'yearly' ? __('Yearly') : __('Monthly');
    }

    /** Describe when the purchased access ends. */
    public function accessLabel(): string
    {
        if ($this->expires_at === null) {
            return __('Lifetime access');
        }

        return $this->isExpired()
            ? __('Expired :date', ['date' => $this->expires_at->toFormattedDateString()])
            : __('Until :date', ['date' => $this->expires_at->toFormattedDateString()]);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PurchaseStatus::class,
            'amount' => 'float',
            'list_amount' => 'float',
            'discount_amount' => 'float',
            'billing_cycle' => 'string',
            'is_trial' => 'boolean',
            'payment_date' => 'datetime',
            'expires_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
        ];
    }
}
