<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Referral extends Model
{
    protected $fillable = [
        'referrer_id',
        'referred_id',
        'reward_amount',
        'is_paid'
    ];

    protected $casts = [
        'reward_amount' => 'decimal:2',
        'is_paid' => 'boolean'
    ];

    /**
     * Get the referrer (the user who referred someone).
     */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(TelegramUser::class, 'referrer_id');
    }

    /**
     * Get the referred user (the user who was referred).
     */
    public function referred(): BelongsTo
    {
        return $this->belongsTo(TelegramUser::class, 'referred_id');
    }
}
