<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price_rwf',
        'price_kes',
        'price_usd',
        'duration',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'price_rwf' => 'integer',
        'price_kes' => 'integer',
        'price_usd' => 'integer',
    ];

    public function getPriceForLocation(string $location): int
    {
        if (in_array($location, ['Nairobi', 'Mombasa'], true)) {
            return (int) $this->price_kes;
        }

        return (int) $this->price_rwf;
    }

    public function getCurrencyForLocation(string $location): string
    {
        if (in_array($location, ['Nairobi', 'Mombasa'], true)) {
            return 'KES';
        }

        return 'RWF';
    }

    public function applications()
    {
        return $this->hasMany(Application::class);
    }
}
