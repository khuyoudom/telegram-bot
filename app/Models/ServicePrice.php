<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServicePrice extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_id',
        'role',
        'price_usd'
    ];

    protected $casts = [
        'service_id' => 'integer',
        'price_usd' => 'float'
    ];

    /**
     * Get the service associated with this price definition
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
