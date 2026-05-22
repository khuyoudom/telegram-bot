<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    protected $fillable = [
        'order_code',
        'telegram_user_id',
        'service_id',
        'payment_id',
        'player_id',
        'zone_id',
        'price_usd',
        'status',
        'payment_method',
        'cancellation_reason',
        'completed_at'
    ];

    protected $casts = [
        'price_usd' => 'decimal:2',
        'completed_at' => 'datetime'
    ];

    /**
     * Get the Telegram user who placed the order.
     */
    public function telegramUser(): BelongsTo
    {
        return $this->belongsTo(TelegramUser::class, 'telegram_user_id');
    }

    /**
     * Get the service that was ordered.
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    /**
     * Get the payment associated with the order if it was paid directly via KHQR.
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }
}
