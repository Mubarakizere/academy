<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    use HasFactory;

    public const TYPE_PERCENT = 'percent';
    public const TYPE_FIXED_PRICE = 'fixed_price';

    protected $fillable = [
        'code',
        'influencer_id',
        'discount_type',
        'discount_percent',
        'fixed_price',
        'commission_percent',
        'usage_limit',
        'times_used',
        'is_active',
        'expires_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'discount_percent' => 'float',
        'fixed_price' => 'integer',
        'commission_percent' => 'float',
        'expires_at' => 'datetime',
    ];

    public function influencer()
    {
        return $this->belongsTo(User::class, 'influencer_id');
    }

    public function applications()
    {
        return $this->hasMany(Application::class);
    }

    public function coursePrices()
    {
        return $this->hasMany(PromoCodeCoursePrice::class);
    }

    public function isFixedPrice(): bool
    {
        return $this->discount_type === self::TYPE_FIXED_PRICE;
    }

    /**
     * Resolve the fixed price configured for a specific course (service) and currency, if any.
     */
    public function getFixedPriceForCourse(?int $courseId, string $currency = 'RWF'): ?int
    {
        if (!$this->isFixedPrice()) {
            return null;
        }

        $currency = strtoupper($currency);
        $coursePrices = $this->relationLoaded('coursePrices')
            ? $this->coursePrices
            : $this->coursePrices()->get();

        if ($coursePrices->isNotEmpty()) {
            if ($courseId === null) {
                return null;
            }

            $match = $coursePrices->firstWhere('course_id', $courseId);
            if ($match === null) {
                return null;
            }

            if ($currency === 'KES') {
                return $match->price_kes !== null ? (int) $match->price_kes : null;
            }

            if ($currency === 'TZS') {
                return $match->price_tzs !== null ? (int) $match->price_tzs : null;
            }

            return $match->price_rwf !== null ? (int) $match->price_rwf : null;
        }

        if ($currency !== 'RWF') {
            return null;
        }

        return $this->fixed_price !== null ? (int) $this->fixed_price : null;
    }

    /**
     * Calculate tuition pricing breakdown for the given base course price.
     *
     * @return array{original_price: int, discount_amount: int, final_price: int, discount_type: string, discount_percent: float, fixed_price: int|null}
     */
    public function calculatePricing(int $originalPrice, ?int $courseId = null, string $currency = 'RWF'): array
    {
        $originalPrice = max(0, $originalPrice);

        if ($this->isFixedPrice()) {
            $setPrice = $this->getFixedPriceForCourse($courseId, $currency);
            if ($setPrice === null) {
                return [
                    'original_price' => $originalPrice,
                    'discount_amount' => 0,
                    'final_price' => $originalPrice,
                    'discount_type' => self::TYPE_FIXED_PRICE,
                    'discount_percent' => 0.0,
                    'fixed_price' => null,
                ];
            }

            $finalPrice = max(0, $setPrice);

            return [
                'original_price' => $originalPrice,
                'discount_amount' => max(0, $originalPrice - $finalPrice),
                'final_price' => $finalPrice,
                'discount_type' => self::TYPE_FIXED_PRICE,
                'discount_percent' => 0.0,
                'fixed_price' => $finalPrice,
            ];
        }

        $discountPercent = (float) $this->discount_percent;
        $discountAmount = (int) round(($originalPrice * $discountPercent) / 100);
        $finalPrice = max(0, $originalPrice - $discountAmount);

        return [
            'original_price' => $originalPrice,
            'discount_amount' => $discountAmount,
            'final_price' => $finalPrice,
            'discount_type' => self::TYPE_PERCENT,
            'discount_percent' => $discountPercent,
            'fixed_price' => null,
        ];
    }

    /**
     * Build the student-facing confirmation message when this promo code is applied.
     */
    public function appliedMessage(array $pricing, string $currency = 'RWF'): string
    {
        if ($this->isFixedPrice()) {
            return 'Special Price Promo Applied! Tuition set to ' . number_format($pricing['final_price']) . " {$currency}.";
        }

        return "{$pricing['discount_percent']}% Promo Discount Applied!";
    }

    public function isValid(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        if ($this->usage_limit !== null && $this->times_used >= $this->usage_limit) {
            return false;
        }

        if ($this->isFixedPrice()) {
            $hasCoursePrices = $this->relationLoaded('coursePrices')
                ? $this->coursePrices->isNotEmpty()
                : $this->coursePrices()->exists();

            if (!$hasCoursePrices && $this->fixed_price === null) {
                return false;
            }
        }

        return true;
    }

    public function isValidForCourse(?int $courseId, string $currency = 'RWF'): bool
    {
        if (!$this->isValid()) {
            return false;
        }

        if ($this->isFixedPrice()) {
            return $this->getFixedPriceForCourse($courseId, $currency) !== null;
        }

        return true;
    }
}
