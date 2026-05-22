<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    protected $fillable = [
        'payment_code',
        'telegram_user_id',
        'amount',
        'currency',
        'type',
        'status',
        'qr_payload',
        'qr_image_url',
        'expires_at',
        'paid_at',
        'txn_id',
        'raw_callback_payload'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'raw_callback_payload' => 'array',
        'expires_at' => 'datetime',
        'paid_at' => 'datetime'
    ];

    /**
     * Get the Telegram user who initiated the payment.
     */
    public function telegramUser(): BelongsTo
    {
        return $this->belongsTo(TelegramUser::class, 'telegram_user_id');
    }

    /**
     * Get the order associated with this payment if it is a direct purchase.
     */
    public function order(): HasOne
    {
        return $this->hasOne(Order::class, 'payment_id');
    }

    /**
     * Check if payment has expired.
     */
    public function isExpired(): bool
    {
        if ($this->status !== 'pending') {
            return false;
        }
        return $this->expires_at && $this->expires_at->isPast();
    }
}
