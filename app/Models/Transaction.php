<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    protected $table = 'tbl_transaksi';
    protected $primaryKey = 'id_transaksi';
    public $timestamps = false;

    protected $fillable = [
        'tanggal',
        'id_pelanggan',
        'total_belanja',
        'payment_method',
        'payment_amount',
        'kasir_id',
        'invoice_number',
        'diskon',
        'membership_discount',
        'points_earned',
        'payment_status',
        'payment_proof_path',
        'paid_at',
        'confirmed_by',
        'confirmed_at',
        'rejection_reason',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'total_belanja' => 'decimal:2',
        'payment_amount' => 'decimal:2',
        'diskon' => 'decimal:2',
        'membership_discount' => 'decimal:2',
        'points_earned' => 'integer',
        'paid_at' => 'datetime',
        'confirmed_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'id_pelanggan', 'id_pelanggan');
    }

    public function details(): HasMany
    {
        return $this->hasMany(TransactionDetail::class, 'id_transaksi', 'id_transaksi');
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function membershipPointEntries(): HasMany
    {
        return $this->hasMany(MembershipPointEntry::class, 'transaction_id', 'id_transaksi');
    }

    public function paymentEvents(): HasMany
    {
        return $this->hasMany(TransactionPaymentEvent::class, 'transaction_id', 'id_transaksi')
            ->orderBy('created_at');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
