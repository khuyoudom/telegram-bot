<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromoCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'type',
        'value',
        'max_uses',
        'uses_count',
        'is_active',
        'expires_at'
    ];

    protected $casts = [
        'value' => 'float',
        'max_uses' => 'integer',
        'uses_count' => 'integer',
        'is_active' => 'boolean',
        'expires_at' => 'datetime'
    ];

    /**
     * Get orders that used this promo code
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
