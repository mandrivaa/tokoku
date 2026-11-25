<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionDetail extends Model
{
    protected $table = 'tbl_detail_transaksi';
    protected $primaryKey = 'id_detail';
    public $timestamps = false;

    protected $fillable = ['id_transaksi', 'id_produk', 'nama_produk', 'jumlah', 'harga'];

    protected $casts = [
        'harga' => 'decimal:2',
        'jumlah' => 'integer',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'id_transaksi', 'id_transaksi');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'id_produk');
    }
}
