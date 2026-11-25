<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoyaltySetting extends Model
{
    protected $fillable = [
        'id',
        'spend_per_point',
        'minimum_purchase',
        'points_active',
    ];

    protected $casts = [
        'spend_per_point' => 'integer',
        'minimum_purchase' => 'integer',
        'points_active' => 'boolean',
    ];
}
