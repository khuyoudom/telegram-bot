<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    protected $fillable = [
        'category_id',
        'name_en',
        'name_kh',
        'price_usd',
        'stock_count',
        'is_auto_stock',
        'status',
        'description_en',
        'description_kh',
        'sort_order'
    ];

    protected $casts = [
        'price_usd' => 'decimal:2',
        'stock_count' => 'integer',
        'is_auto_stock' => 'boolean',
        'sort_order' => 'integer'
    ];

    /**
     * Get the category that this service belongs to.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Get the orders associated with this service.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'service_id');
    }

    /**
     * Get localized name.
     */
    public function getName(string $lang = 'en'): string
    {
        return $lang === 'kh' ? $this->name_kh : $this->name_en;
    }

    /**
     * Get localized description.
     */
    public function getDescription(string $lang = 'en'): ?string
    {
        return $lang === 'kh' ? $this->description_kh : $this->description_en;
    }

    /**
     * Check if the service has stock.
     */
    public function hasStock(): bool
    {
        if ($this->is_auto_stock) {
            return true;
        }
        return $this->stock_count > 0;
    }
}
