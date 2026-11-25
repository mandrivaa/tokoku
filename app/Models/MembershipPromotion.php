<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MembershipPromotion extends Model
{
    protected $fillable = [
        'name',
        'discount_type',
        'discount_value',
        'minimum_purchase',
        'maximum_discount',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'minimum_purchase' => 'decimal:2',
        'maximum_discount' => 'decimal:2',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];
}
