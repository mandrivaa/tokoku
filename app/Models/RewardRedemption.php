<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RewardRedemption extends Model
{
    protected $fillable = [
        'membership_id',
        'reward_id',
        'redeemed_by',
        'idempotency_key',
        'points_cost',
        'status',
    ];

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    public function reward(): BelongsTo
    {
        return $this->belongsTo(MembershipReward::class, 'reward_id');
    }

    public function pointEntry(): BelongsTo
    {
        return $this->belongsTo(MembershipPointEntry::class, 'id', 'redemption_id');
    }
}
