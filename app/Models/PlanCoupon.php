<?php

namespace App\Models;

use Database\Factories\PlanCouponFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $type
 * @property string $value
 * @property int|null $max_uses
 * @property int $used_count
 * @property Carbon|null $expires_at
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'code', 'type', 'value', 'max_uses', 'used_count', 'expires_at', 'is_active',
])]
class PlanCoupon extends Model
{
    /** @use HasFactory<PlanCouponFactory> */
    use HasFactory;

    public const TYPE_PERCENT = 'percent';

    public const TYPE_FIXED = 'fixed';

    /** @var array<string, string> */
    public const TYPES = [
        self::TYPE_PERCENT => 'Percentage',
        self::TYPE_FIXED => 'Fixed amount',
    ];

    /** Find a coupon by its code, ignoring case and surrounding spaces. */
    public static function lookup(?string $code): ?self
    {
        $normalised = strtoupper(trim((string) $code));

        if ($normalised === '') {
            return null;
        }

        return self::query()->where('code', $normalised)->first();
    }

    /** Explain why the coupon cannot be used right now, or null when it can. */
    public function unavailableReason(): ?string
    {
        if (! $this->is_active) {
            return __('This coupon is no longer available.');
        }

        if ($this->expires_at !== null && $this->expires_at->endOfDay()->isPast()) {
            return __('This coupon has expired.');
        }

        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) {
            return __('This coupon has reached its usage limit.');
        }

        return null;
    }

    /** Determine whether the coupon can still be applied to a payment. */
    public function isUsable(): bool
    {
        return $this->unavailableReason() === null;
    }

    /** Calculate the discount for a subtotal, never more than the subtotal. */
    public function discountFor(float $subtotal): float
    {
        $discount = $this->type === self::TYPE_PERCENT
            ? $subtotal * ((float) $this->value) / 100
            : (float) $this->value;

        return round(max(0, min($discount, $subtotal)), 2);
    }

    /** A short description of the discount. */
    public function label(): string
    {
        return $this->type === self::TYPE_PERCENT
            ? rtrim(rtrim(number_format((float) $this->value, 2), '0'), '.').'% off'
            : number_format((float) $this->value, 2).' off';
    }

    /** Get the attributes that should be cast. */
    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'max_uses' => 'integer',
            'used_count' => 'integer',
            'expires_at' => 'date',
            'is_active' => 'boolean',
        ];
    }
}
