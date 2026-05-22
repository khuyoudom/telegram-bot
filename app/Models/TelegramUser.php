<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TelegramUser extends Model
{
    protected $table = 'telegram_users';
    
    // Telegram ID is a large integer and is the primary key
    public $incrementing = false;
    protected $keyType = 'int';

    protected $fillable = [
        'id',
        'first_name',
        'last_name',
        'username',
        'chat_id',
        'language',
        'status',
        'referral_code',
        'referred_by',
        'referrals_count',
        'current_step',
        'temp_data'
    ];

    protected $casts = [
        'temp_data' => 'array',
        'referrals_count' => 'integer',
    ];

    /**
     * Get the user's linked wallet.
     */
    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class, 'telegram_user_id');
    }

    /**
     * Get the user's orders.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'telegram_user_id');
    }

    /**
     * Get the user's payments.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'telegram_user_id');
    }

    /**
     * Get the user's transactions.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'telegram_user_id');
    }

    /**
     * Get the referrer (who referred this user).
     */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(TelegramUser::class, 'referred_by');
    }

    /**
     * Get the list of referrals made by this user.
     */
    public function referrals(): HasMany
    {
        return $this->hasMany(TelegramUser::class, 'referred_by');
    }

    /**
     * Check if user is banned.
     */
    public function isBanned(): bool
    {
        return $this->status === 'banned';
    }
}
