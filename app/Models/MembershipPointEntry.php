<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipPointEntry extends Model
{
    protected $fillable = [
        'membership_id',
        'redemption_id',
        'transaction_id',
        'performed_by',
        'entry_type',
        'direction',
        'points',
        'balance_after',
        'description',
    ];

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    public function redemption(): BelongsTo
    {
        return $this->belongsTo(RewardRedemption::class, 'redemption_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id', 'id_transaksi');
    }
}
