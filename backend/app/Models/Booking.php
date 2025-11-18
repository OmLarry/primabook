<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    protected $fillable = [
        'code',
        'user_id',
        'item_id',
        'option_id',
        'date',        // Y-m-d
        'time',        // "HH:MM"
        'status',      // pending / confirmed / cancelled / failed
        'payment_status', // unpaid / paid / partial / failed
        'paid_amount', // nullable decimal
        'notes',
        'meta',        // json nullable
    ];

    protected $casts = [
        'date' => 'date',
        'meta' => 'array',
        'paid_amount' => 'decimal:2',
    ];

    // relations
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(ItemOption::class, 'option_id');
    }
}
