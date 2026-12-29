<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PromoCodeCoursePrice extends Model
{
    use HasFactory;

    protected $fillable = [
        'promo_code_id',
        'course_id',
        'price_rwf',
        'price_kes',
        'price_tzs',
    ];

    protected $casts = [
        'price_rwf' => 'integer',
        'price_kes' => 'integer',
        'price_tzs' => 'integer',
    ];

    public function promoCode()
    {
        return $this->belongsTo(PromoCode::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }
}
