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
        'duration',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'price_rwf' => 'integer',
    ];

    public function getPriceForLocation(string $location): int
    {
        return $this->price_rwf;
    }

    public function getCurrencyForLocation(string $location): string
    {
        return 'RWF';
    }

    public function applications()
    {
        return $this->hasMany(Application::class);
    }
}
