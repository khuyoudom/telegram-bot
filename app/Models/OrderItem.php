<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'service_id',
        'quantity',
        'price_usd'
    ];

    protected $casts = [
        'order_id' => 'integer',
        'service_id' => 'integer',
        'quantity' => 'integer',
        'price_usd' => 'float'
    ];

    /**
     * Get the parent order
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get the product service mapped to this line item
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
