<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Membership extends Model
{
    protected $fillable = [
        'customer_id',
        'member_number',
        'qr_token',
        'joined_at',
        'is_active',
    ];

    protected $casts = [
        'joined_at' => 'date',
        'is_active' => 'boolean',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id_pelanggan');
    }

    public function pointEntries(): HasMany
    {
        return $this->hasMany(MembershipPointEntry::class);
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(RewardRedemption::class);
    }

    public function pointBalance(): int
    {
        $earned = $this->pointEntries()->where('direction', 'in')->sum('points');
        $spent = $this->pointEntries()->where('direction', 'out')->sum('points');

        return (int) $earned - (int) $spent;
    }
}
